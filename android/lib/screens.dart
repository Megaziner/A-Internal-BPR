import 'dart:async';
import 'dart:ui' show FontFeature;

import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:dio/dio.dart';
import 'package:intl/intl.dart';
import 'package:timezone/timezone.dart' as tz;
import 'client.dart';
import 'ui.dart';
import 'activities.dart';
import 'field_camera.dart';
export 'ui.dart' show alert;

class Login extends StatefulWidget{
  const Login(this.api,{super.key});final Client api;
  @override State<Login> createState()=>_LoginState();
}
class _LoginState extends State<Login>{
  final name=TextEditingController(),pass=TextEditingController();bool busy=false;String? error;
  @override void dispose(){name.dispose();pass.dispose();super.dispose();}
  Future<void> signIn() async {
    if (busy) return;
    setState(() { busy = true; error = null; });
    try {
      await widget.api.login(name.text.trim(), pass.text);
    } catch (e) {
      if (mounted) setState(() => error = message(e));
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    backgroundColor: bankNavy,
    body: SafeArea(child: Center(child: ConstrainedBox(
      constraints: const BoxConstraints(maxWidth: 440),
      child: ListView(shrinkWrap: true, padding: const EdgeInsets.all(22), children: [
        const ClipRRect(
          borderRadius: BorderRadius.all(Radius.circular(14)),
          child: Align(
            heightFactor: 0.46,
            child: Image(
              image: AssetImage('assets/bk_hub_bank_logo.webp'),
              width: double.infinity,
              fit: BoxFit.fitWidth,
              semanticLabel: 'Logo Bank Kotabaru',
            ),
          ),
        ),
        const SizedBox(height: 12),
        const Text('BK-Hub', textAlign: TextAlign.center,
          style: TextStyle(color: Colors.white, fontSize: 20, fontWeight: FontWeight.w700)),
        const SizedBox(height: 20),
        BankCard(padding: const EdgeInsets.all(20), child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            const Text('Masuk sebagai petugas', style: TextStyle(fontSize: 20, fontWeight: FontWeight.w700)),
            const SizedBox(height: 16),
            AutofillGroup(child: Column(children: [
              TextField(controller: name, autofillHints: const [AutofillHints.username],
                textInputAction: TextInputAction.next, decoration: const InputDecoration(labelText: 'Nama pengguna')),
              const SizedBox(height: 11),
              TextField(controller: pass, obscureText: true, autofillHints: const [AutofillHints.password],
                onSubmitted: (_) => signIn(), decoration: const InputDecoration(labelText: 'Sandi')),
            ])),
            if (error != null) Notice(error!),
            const SizedBox(height: 16),
            FilledButton(style: bankAccentButton, onPressed: busy ? null : signIn,
              child: Text(busy ? 'Memeriksa…' : 'Masuk')),
          ],
        )),
      ]),
    ))),
  );

}

class Home extends StatefulWidget {
  const Home(this.api, {super.key});
  final Client api;

  @override
  State<Home> createState() => _HomeState();
}

class _HomeState extends State<Home> {
  Data? value;
  List<Data>? month;
  String? monthPeriod;
  bool pending = false, busy = false, offline = false, loadingMonth = true;
  bool loading = false;
  String? error;

  @override
  void initState() {
    super.initState();
    load();
  }

  Future<void> load() async {
    if (loading) return;
    loading = true;
    final vault = widget.api.db!;
    Data? response;
    String? problem;
    try {
      try {
        response = await widget.api.home();
      } catch (e) {
        response = await vault.read('home');
        problem = message(e);
      }
      final savedEvent = await widget.api.breakPending('attendance_pending');
      if (!mounted) return;
      setState(() {
        value = response;
        error = problem;
        pending = savedEvent != null;
        offline = problem != null;
        loadingMonth = problem == null;
      });
    } catch (e) {
      if (mounted) setState(() { error = message(e); offline = true; loadingMonth = false; });
    } finally {
      loading = false;
    }
    if (mounted && !offline) unawaited(loadMonth());
  }

  int monthRequest = 0;

  Future<void> loadMonth() async {
    final request = ++monthRequest;
    final day = dayWita();
    try {
      final sessions = await widget.api.allPages('/attendance', {'from': day.substring(0, 7) + '-01', 'to': day});
      if (mounted && request == monthRequest) setState(() {
        month = sessions;
        monthPeriod = day.substring(0, 7);
      });
    } catch (_) {
      // The attendance card remains usable if the monthly history is unavailable.
    } finally {
      if (mounted && request == monthRequest) setState(() => loadingMonth = false);
    }
  }

  Future<void> record(String? action) async {
    if (busy) return;
    setState(() => busy = true);
    try {
      final result = await recordBreakWithCamera(context,widget.api,action);
      if (mounted && result != null) alert(context, 'Istirahat dicatat.');
    } catch (e) {
      if (mounted) alert(context, message(e));
    } finally {
      if (mounted) {
        await load();
        if (mounted) setState(() => busy = false);
      }
    }
  }

  Widget actionButton(String action, bool face, {bool accent = false}) => FilledButton.icon(
    style: accent ? bankAccentButton : null,
    onPressed: busy || pending || offline ? null : () => record(action),
    icon: Icon(face ? Icons.face_retouching_natural : Icons.schedule),
    label: Text(names[action]! + (face ? ' dengan wajah' : '')),
  );

  Widget section(String title, List<Widget> children) => BankCard(
    child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      Text(title, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
      const SizedBox(height: 11),
      ...children,
    ]),
  );

  @override
  Widget build(BuildContext context) {
    final attendance = value?['attendance'] as Data?;
    final actions = (attendance?['available'] as List? ?? const []).where(isBreak).cast<String>();
    final events = (attendance?['events'] as List? ?? const []).cast<Map>();
    final faceRequired = attendance?['face_required'] == true;
    final person = widget.api.user?['name']?.toString().trim() ?? '';
    final team = value?['user']?['team']?.toString();
    final monthItems = monthPeriod == dayWita().substring(0, 7) ? month : null;
    final today = DateTime.parse(dayWita());
    final personalKpi = value?['kpi'];
    final kpiMetrics = personalKpi is Map &&
            personalKpi['month'] == dayWita().substring(0, 7)
        ? (personalKpi['metrics'] as List? ?? const []).whereType<Map>()
        : const <Map>[];
    final monthName = DateFormat('MMMM', 'id').format(today);

    String latest(String action) {
      final matches = events.where((event) => event['action'] == action);
      return matches.isEmpty ? '—' : timeWita(matches.last['effective_at'] as String);
    }

    Widget timestamp(String label, String content) => Expanded(child: _HomeValue(label, content));
    Widget quickLink(String label, IconData icon, String path) => Expanded(
      child: OutlinedButton(
        style: OutlinedButton.styleFrom(
          padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 3),
          minimumSize: const Size(0, 56),
        ),
        onPressed: () => context.go(path),
        child: Column(children: [BankIcon(icon), const SizedBox(height: 5), Text(label, textAlign: TextAlign.center)]),
      ),
    );

    return RefreshIndicator(
      onRefresh: load,
      child: ListView(
        padding: const EdgeInsets.only(bottom: 16),
        physics: const AlwaysScrollableScrollPhysics(),
        children: [
          Container(
              width: double.infinity,
              padding: const EdgeInsets.fromLTRB(19, 21, 19, 51),
              decoration: const BoxDecoration(
                borderRadius: BorderRadius.vertical(bottom: Radius.circular(21)),
                gradient: LinearGradient(colors: [Color(0xff102845), Color(0xff1a61bd)],
                  begin: Alignment.topLeft, end: Alignment.bottomRight),
              ),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                BankPill(team == null ? 'Petugas lapangan' : team + ' · Petugas lapangan',
                  color: const Color(0x3347a2ff), ink: Colors.white),
                const SizedBox(height: 8),
                Text(person.isEmpty ? 'Halo, Petugas' : 'Halo, ' + person.split(RegExp(r'\s+')).first,
                  style: const TextStyle(color: Colors.white, fontSize: 25, fontWeight: FontWeight.w700)),
                const _HomeClock(),
              ]),
          ),
          Transform.translate(
            offset: const Offset(0, -28),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 14),
              child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                if (error != null) ...[
                  Notice(value == null ? error! : 'Data terakhir tersimpan. ' + error!),
                  const SizedBox(height: 10),
                ],
                if (pending) ...[
                  const Notice('Tindakan terakhir menunggu konfirmasi server.'),
                  FilledButton(
                    onPressed: busy ? null : () => record(null),
                    child: const Text('Coba lagi dengan transaksi yang sama'),
                  ),
                  const SizedBox(height: 10),
                ],
                BankCard(child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [
                    const Flexible(child: Text('Istirahat hari ini', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700))),
                    if (attendance != null) Flexible(child: BankPill(
                      attendance['status'] == 'Istirahat' ? 'Sedang istirahat'
                        : events.any((event) => event['action'] == 'break_end') ? 'Selesai istirahat' : 'Belum istirahat',
                    )),
                  ]),
                  const SizedBox(height: 13),
                  if (attendance == null && error == null) const LinearProgressIndicator(),
                  if (attendance != null) Row(children: [
                    timestamp('Mulai', latest('break_start')),
                    timestamp('Selesai', attendance['status'] == 'Istirahat' ? '—' : latest('break_end')),
                    timestamp('Durasi selesai', '${(attendance['break_seconds'] as num? ?? 0) ~/ 60} mnt'),
                  ]),
                  for (final action in actions)
                    Padding(padding: const EdgeInsets.only(top: 12), child: actionButton(action, faceRequired, accent: true)),
                ])),
                const SizedBox(height: 10),
                section('Akses cepat', [
                  Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    quickLink('Kegiatan', Icons.assignment_outlined, '/kegiatan'),
                    const SizedBox(width: 6),
                    quickLink('Riwayat', Icons.history_outlined, '/riwayat'),
                    const SizedBox(width: 6),
                    quickLink('ATK', Icons.inventory_2_outlined, '/atk'),
                  ]),
                ]),
                const SizedBox(height: 10),
                if (kpiMetrics.isNotEmpty) ...[
                  section('KPI saya · ' + monthName, [
                    for (final metric in kpiMetrics) _PersonalKpiTile(metric),
                  ]),
                  const SizedBox(height: 10),
                ],
                section('Istirahat ' + monthName, [
                  if (monthItems != null) Row(children: [
                    timestamp('Hari tercatat', monthItems.where((row) => (row['break_count'] as num? ?? 0) > 0).length.toString()),
                    timestamp('Sesi selesai', monthItems.fold<int>(0, (count, row) =>
                      count + (row['events'] as List? ?? []).where((event) => event['action'] == 'break_end').length).toString()),
                    timestamp('Perlu dicek', monthItems.where((row) => row['needs_review'] == true).length.toString()),
                  ]) else if (loadingMonth) const LinearProgressIndicator()
                  else const Text('Ringkasan bulanan belum dapat dimuat.', style: TextStyle(color: bankMuted)),
                ]),
                TextButton(onPressed: busy ? null : load, child: const Text('Segarkan status')),
              ]),
            ),
          ),
        ],
      ),
    );
  }
}

class _PersonalKpiTile extends StatelessWidget {
  const _PersonalKpiTile(this.metric);

  final Map metric;

  @override
  Widget build(BuildContext context) {
    final formatter = NumberFormat('#,##0.##', 'id');
    String amount(Object? value) => value is num
        ? (metric['unit'] == 'Rp' ? 'Rp' : '') + formatter.format(value)
        : '—';
    final percent = metric['percent'];
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          Expanded(
            child: Text(metric['label'].toString(),
                style: const TextStyle(fontWeight: FontWeight.w700)),
          ),
          BankPill(percent is num ? '${formatter.format(percent)}%' : '—'),
        ]),
        const SizedBox(height: 4),
        Text('Realisasi ${amount(metric['actual'])} · Target ${amount(metric['target'])}'),
      ]),
    );
  }
}

class _HomeValue extends StatelessWidget {
  const _HomeValue(this.label, this.value);
  final String label;
  final String value;

  @override
  Widget build(BuildContext context) => Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
    Text(value, style: const TextStyle(color: bankNavy, fontSize: 17, fontWeight: FontWeight.w700)),
    Text(label, style: const TextStyle(color: bankMuted, fontSize: 11)),
  ]);
}

class _HomeClock extends StatefulWidget {
  const _HomeClock();

  @override
  State<_HomeClock> createState() => _HomeClockState();
}

class _HomeClockState extends State<_HomeClock> {
  late final Timer timer;

  @override
  void initState() {
    super.initState();
    timer = Timer.periodic(const Duration(seconds: 1), (_) => setState(() {}));
  }

  @override
  void dispose() {
    timer.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final now = tz.TZDateTime.now(tz.getLocation('Asia/Makassar'));
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Wrap(crossAxisAlignment: WrapCrossAlignment.center, spacing: 8, children: [
        Text(DateFormat('HH:mm:ss').format(now), style: const TextStyle(
          fontSize: 39, letterSpacing: -1, color: Colors.white,
          fontWeight: FontWeight.w800, fontFeatures: [FontFeature.tabularFigures()],
        )),
        const Text('WITA', style: TextStyle(color: bankGold, fontSize: 13, fontWeight: FontWeight.w700)),
      ]),
      Text(DateFormat('EEEE, d MMMM yyyy', 'id').format(now), style: const TextStyle(color: Color(0xffd9e9fa), fontSize: 13)),
    ]);
  }
}
class History extends StatefulWidget{const History(this.api,{super.key});final Client api;@override State<History> createState()=>_HistoryState();}
class _HistoryState extends State<History>{
  List<Data> reports=[],sessions=[],corrections=[];String date=dayWita();String? err;bool loaded=false;
  @override void initState(){super.initState();load();}
  Future<void> load()async{
    try{final results=await Future.wait([widget.api.allPages('/reports',{'from':date,'to':date}),widget.api.allPages('/attendance',{'from':date,'to':date}),widget.api.allPages('/attendance/corrections')]);
      if(mounted)setState((){reports=results[0];sessions=results[1];corrections=results[2];err=null;loaded=true;});}
    catch(e){if(mounted)setState(()=>err=message(e));}
  }
  Future<void> correct([Data? event])async{
    final cache='correction_pending';var pending=await widget.api.breakPending(cache);if(!mounted)return;
    if(pending==null){
      String action=event?['action']??'break_start',reason='',time=event==null?'':timeWita(event['effective_at']);
      final ok=await showDialog<bool>(context:context,builder:(ctx)=>StatefulBuilder(builder:(ctx,set)=>AlertDialog(title:const Text('Koreksi istirahat'),content:SingleChildScrollView(child:Column(mainAxisSize:MainAxisSize.min,children:[
        Text(date+' · WITA'),DropdownButton<String>(isExpanded:true,value:action,items:names.entries.map((e)=>DropdownMenuItem(value:e.key,child:Text(e.value))).toList(),onChanged:event!=null?null:(v)=>set(()=>action=v!)),
        TextButton(onPressed:()async{final v=await pickTime(ctx);if(v!=null)set(()=>time=v);},child:Text(time.isEmpty?'Pilih jam usulan':time)),TextField(onChanged:(v)=>set(()=>reason=v),decoration:const InputDecoration(labelText:'Alasan'))])),
        actions:[TextButton(onPressed:()=>Navigator.pop(ctx),child:const Text('Batal')),FilledButton(onPressed:time.isEmpty||reason.trim().length<3?null:()=>Navigator.pop(ctx,true),child:const Text('Ajukan'))])));
      if(ok!=true)return;pending={'key':widget.api.uuid.v4(),'p':{'work_date':date,'action':action,'time':time,'reason':reason,if(event!=null)'event_id':event['id']}};await widget.api.db!.put(cache,pending);
    }
    try{await widget.api.post('/attendance/corrections',pending['p'],pending['key']);await widget.api.db!.remove(cache);await load();}
    on DioException catch(e){if([403,404,409,422].contains(e.response?.statusCode))await widget.api.db!.remove(cache);if(mounted)alert(context,message(e));}
  }
  Future<void> detail(String id)async{
    try{final report=await widget.api.get('/reports/'+id);if(!mounted)return;
      await Navigator.push(context,MaterialPageRoute(builder:(c)=>ReportView(widget.api,report)));await load();
    }catch(e){if(mounted)alert(context,message(e));}
  }
  @override Widget build(BuildContext c)=>SheetList('Riwayat',[
    OutlinedButton(onPressed:()async{final d=await pickDay(c,date);if(d!=null){setState((){date=d;loaded=false;reports=[];sessions=[];});await load();}},child:Text(date+' · WITA')),
    if(err!=null)Notice(err!),if(!loaded && err==null)const LinearProgressIndicator(),
    Text('Riwayat istirahat',style:Theme.of(c).textTheme.titleLarge),
    if (loaded && sessions.isEmpty) const BankCard(child: Text('Belum ada catatan istirahat pada tanggal ini.')),
    for (final session in sessions) BankCard(child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        Row(children: [
          const BankIcon(Icons.coffee_outlined),
          const SizedBox(width: 8),
          Expanded(child: Text(DateFormat('EEEE, d MMMM yyyy', 'id').format(DateTime.parse(date)),
            style: const TextStyle(fontWeight: FontWeight.w700))),
        ]),
        const SizedBox(height: 6),
        Text('Total istirahat ${session['break_seconds'] ~/ 60} menit', style: const TextStyle(color: bankMuted)),
        for (final event in session['events'])
          if (isBreak(event['action']))
            ListTile(
              contentPadding: EdgeInsets.zero,
              title: Text(names[event['action']]!),
              subtitle: Text(timeWita(event['effective_at']) + ' WITA'),
              trailing: TextButton(onPressed: () => correct(Data.from(event)), child: const Text('Koreksi')),
            ),
      ],
    )),
    OutlinedButton(onPressed:()=>correct(),child:const Text('Ajukan tindakan terlewat / coba lagi')),
    for(final x in corrections.where((r)=>r['work_date']==date && isBreak(r['action'])))ListTile(title:Text('Koreksi · '+x['status']),subtitle:Text(x['reason']+' '+(x['note']??''))),
    Text('Laporan kegiatan',style:Theme.of(c).textTheme.titleLarge),for(final r in reports)Card(child:ListTile(title:Text(r['label']),subtitle:Text(r['status']),trailing:const Icon(Icons.chevron_right),onTap:()=>detail(r['id']))),
    if(loaded && reports.isEmpty)const Text('Belum ada laporan pada tanggal ini.')
  ],refresh:load);
}
