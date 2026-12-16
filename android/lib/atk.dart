import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:timezone/timezone.dart' as tz;

import 'client.dart';
import 'ui.dart';

class AtkScreen extends StatefulWidget {
  const AtkScreen(this.api, {super.key});
  final Client api;

  @override
  State<AtkScreen> createState() => _AtkScreenState();
}

class _AtkScreenState extends State<AtkScreen> {
  static const pendingKey = 'atk_pending';
  final note = TextEditingController();
  final quantities = <int, int>{};
  final labels = <int, Data>{};
  List<Data> catalog = [];
  List<Data> requests = [];
  Data? pending;
  bool loading = true, busy = false, paging = false;
  int page = 1, lastPage = 1;
  String? problem;

  @override
  void initState() {
    super.initState();
    load();
  }

  @override
  void dispose() {
    note.dispose();
    super.dispose();
  }

  List<Data> rows(Data reply) => (reply['data'] as List).map((row) => Data.from(row)).toList();

  Future<void> load() async {
    final vault = widget.api.db;
    if (vault == null) return;
    setState(() { loading = true; problem = null; });
    try {
      final stored = await vault.read(pendingKey);
      if (mounted) setState(() => pending = stored == null ? null : Data.from(stored));
      final replies = await Future.wait([
        widget.api.allPages('/atk/items'),
        widget.api.get('/atk/requests'),
      ]);
      if (!mounted) return;
      final items = replies[0] as List<Data>;
      final history = replies[1] as Data;
      setState(() {
        catalog = items;
        labels.addEntries(items.map((item) => MapEntry(item['id'] as int, item)));
        requests = rows(history);
        page = 1;
        lastPage = history['meta']['last_page'] as int;
      });
    } catch (error) {
      if (mounted) setState(() => problem = message(error));
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  Future<void> more() async {
    if (paging || loading || page >= lastPage) return;
    final next = page + 1;
    setState(() => paging = true);
    try {
      final response = await widget.api.get('/atk/requests', {'page': next});
      if (!mounted) return;
      final existing = requests.map((row) => row['id']).toSet();
      setState(() {
        requests.addAll(rows(response).where((row) => !existing.contains(row['id'])));
        page = next;
        lastPage = response['meta']['last_page'] as int;
      });
    } catch (error) {
      if (mounted) alert(context, message(error));
    } finally {
      if (mounted) setState(() => paging = false);
    }
  }

  Future<void> choose([int? existing]) async {
    if (catalog.isEmpty) return;
    final first = existing == null ? catalog.first : labels[existing]!;
    final options = existing != null && catalog.every((row) => row['id'] != existing)
        ? [first, ...catalog] : catalog;
    var id = first['id'] as int;
    var quantity = quantities[id] ?? 1;
    final answer = await showDialog<MapEntry<int, int>>(context: context, builder: (dialogContext) => StatefulBuilder(
      builder: (context, update) {
        final item = labels[id]!;
        return AlertDialog(
          title: Text(existing == null ? 'Pilih barang ATK' : 'Ubah jumlah'),
          content: SingleChildScrollView(child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            DropdownButton<int>(
              isExpanded: true, value: id,
              items: [for (final entry in options) DropdownMenuItem<int>(
                value: entry['id'] as int,
                child: Text('${entry['name']} · ${entry['code']}', overflow: TextOverflow.ellipsis),
              )],
              onChanged: existing != null ? null : (value) => update(() {
                id = value!;
                quantity = quantities[id] ?? 1;
              }),
            ),
            Text('Stok tersedia ${item['stock']} ${item['unit']}', style: const TextStyle(color: bankMuted)),
            const SizedBox(height: 14),
            TextFormField(
              key: ValueKey(id), initialValue: quantity == 0 ? '' : quantity.toString(),
              keyboardType: TextInputType.number,
              decoration: InputDecoration(labelText: 'Jumlah (${item['unit']})'),
              onChanged: (value) => update(() => quantity = int.tryParse(value) ?? 0),
            ),
          ])),
          actions: [
            TextButton(onPressed: () => Navigator.pop(dialogContext), child: const Text('Batal')),
            FilledButton(
              onPressed: quantity < 1 || quantity > 1000000 ? null : () => Navigator.pop(dialogContext, MapEntry(id, quantity)),
              child: const Text('Simpan'),
            ),
          ],
        );
      },
    ));
    if (answer != null && mounted) {
      if (!quantities.containsKey(answer.key) && quantities.length >= 30) {
        alert(context, 'Maksimal 30 jenis barang dalam satu pengajuan.');
        return;
      }
      setState(() => quantities[answer.key] = answer.value);
    }
  }

  Future<void> submit() async {
    if (busy || (pending == null && quantities.isEmpty)) return;
    final vault = widget.api.db;
    if (vault == null) return;
    setState(() => busy = true);
    final submission = pending ?? <String, dynamic>{
      'key': widget.api.uuid.v4(),
      'payload': {
        'note': note.text.trim().isEmpty ? null : note.text.trim(),
        'items': [
          for (final entry in quantities.entries)
            {'item_id': entry.key, 'quantity': entry.value},
        ],
      },
    };
    try {
      await vault.put(pendingKey, submission);
      if (mounted) setState(() => pending = submission);
      await widget.api.post('/atk/requests', submission['payload'], submission['key'] as String);
      await vault.remove(pendingKey);
      if (!mounted) return;
      setState(() { pending = null; quantities.clear(); note.clear(); });
      alert(context, 'Pengajuan ATK sudah diterima.');
      await load();
    } catch (error) {
      if (error is DioException && [403, 409, 422].contains(error.response?.statusCode)) {
        await vault.remove(pendingKey);
        if (mounted) setState(() => pending = null);
      }
      if (mounted) alert(context, message(error));
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  String dateLabel(Object? value) {
    final utc = DateTime.tryParse(value?.toString() ?? '');
    if (utc == null) return '—';
    final wita = tz.TZDateTime.from(utc, tz.getLocation('Asia/Makassar'));
    return DateFormat('d MMM y · HH:mm', 'id').format(wita) + ' WITA';
  }

  Widget requestCard(Data request) {
    final status = request['status'].toString();
    return BankCard(child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      Row(children: [
        Expanded(child: Text(dateLabel(request['created_at']), style: const TextStyle(fontWeight: FontWeight.w700))),
        BankPill(status),
      ]),
      const SizedBox(height: 6),
      for (final item in request['items'] as List)
        Padding(
          padding: const EdgeInsets.symmetric(vertical: 3),
          child: Text('${item['name']} · ${item['quantity']} ${item['unit']}'),
        ),
      if (request['note'] != null) Text('Catatan: ${request['note']}', style: const TextStyle(color: bankMuted)),
      if (request['decision_note'] != null) Text('Keputusan: ${request['decision_note']}', style: const TextStyle(color: bankMuted)),
    ]));
  }

  @override
  Widget build(BuildContext context) => SheetList('ATK', [
    if (loading) const LinearProgressIndicator(),
    if (problem != null) Notice(problem!),
    if (pending != null) BankCard(child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      const Text('Pengajuan menunggu konfirmasi koneksi.'),
      TextButton(onPressed: busy || loading ? null : submit, child: const Text('Coba kirim lagi')),
    ])) else BankCard(child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      const Text('Buat pengajuan', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
      for (final entry in quantities.entries) ListTile(
        contentPadding: EdgeInsets.zero,
        title: Text(labels[entry.key]!['name'].toString()),
        subtitle: Text('${entry.value} ${labels[entry.key]!['unit']}'),
        onTap: busy ? null : () => choose(entry.key),
        trailing: IconButton(
          onPressed: busy ? null : () => setState(() => quantities.remove(entry.key)),
          icon: const Icon(Icons.close), tooltip: 'Hapus barang',
        ),
      ),
      const SizedBox(height: 8),
      OutlinedButton.icon(
        onPressed: loading || busy || catalog.isEmpty ? null : () => choose(),
        icon: const Icon(Icons.add), label: const Text('Pilih barang'),
      ),
      if (!loading && problem == null && catalog.isEmpty)
        const Text('Belum ada barang yang dapat diajukan.', style: TextStyle(color: bankMuted)),
      const SizedBox(height: 8),
      TextField(
        controller: note, enabled: !busy, maxLength: 500, maxLines: 2,
        decoration: const InputDecoration(labelText: 'Catatan kebutuhan', hintText: 'Opsional'),
      ),
      FilledButton(
        style: bankAccentButton,
        onPressed: busy || loading || quantities.isEmpty ? null : submit,
        child: Text(busy ? 'Mengirim…' : 'Kirim pengajuan'),
      ),
    ])),
    Text('Pengajuan saya', style: Theme.of(context).textTheme.titleLarge),
    if (!loading && requests.isEmpty && problem == null) const Text('Belum ada riwayat pengajuan.'),
    for (final request in requests) requestCard(request),
    if (page < lastPage) TextButton(onPressed: paging || loading ? null : more, child: Text(paging ? 'Memuat…' : 'Muat riwayat lagi')),
  ], refresh: () async { if (!busy && !loading && !paging) await load(); });
}
