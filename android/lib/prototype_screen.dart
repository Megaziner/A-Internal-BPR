import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:file_picker/file_picker.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:image/image.dart' as image;
import 'package:image_picker/image_picker.dart';

import 'client.dart';
import 'field_camera.dart';

class PrototypeScreen extends StatefulWidget {
  const PrototypeScreen(this.api, {super.key});
  final Client api;

  @override
  State<PrototypeScreen> createState() => _PrototypeScreenState();
}

class _PrototypeScreenState extends State<PrototypeScreen> {
  Client get api => widget.api;
  MethodChannel? channel;
  Data? draft;
  String? setupError;
  bool writing = false;

  Future<void> connect(int id) async {
    final connection = MethodChannel('kotabaru/monitoring-ui/$id');
    channel = connection;
    connection.setMethodCallHandler(handle);
    try {
      final html = await rootBundle.loadString('assets/monitoring_android.html');
      final mode = api.darkMode.value ? 'dark' : 'light';
      final document = html.replaceFirst('<html lang="id">','<html lang="id" data-appearance="$mode">');
      if (mounted) await connection.invokeMethod<void>('load', document);
    } catch (error) {
      if (mounted) setState(() => setupError = message(error));
    }
  }

  @override
  void dispose() {
    channel?.setMethodCallHandler(null);
    super.dispose();
  }

  Future<String> handle(MethodCall call) async {
    final request = Data.from(jsonDecode(call.arguments as String));
    final id = request['id'];
    try {
      if (call.method != 'request' || !mounted || api.db == null) {
        throw const FormatException('Sesi aplikasi telah berakhir.');
      }
      final result = await dispatch(request['action'] as String, Data.from(request['args'] ?? {}));
      return jsonEncode({'id': id, 'ok': true, 'data': result});
    } catch (error) {
      return jsonEncode({'id': id, 'ok': false, 'error': message(error),
        if (error is DioException) 'status': error.response?.statusCode});
    }
  }

  Future<Object?> dispatch(String action, Data args) async {
    if (const ['identify', 'appearance', 'home', 'month', 'catalog', 'history', 'atk', 'atk-page', 'report', 'proof'].contains(action)) {
      return read(action, args);
    }
    if (action == 'exit') {
      await SystemNavigator.pop();
      return null;
    }
    if (writing) throw const FormatException('Tunggu sampai tindakan sebelumnya selesai.');
    writing = true;
    try {
      return await change(action, args);
    } finally {
      writing = false;
    }
  }

  Data period(Data args) {
    final day = args['date'] as String;
    return {'from': day, 'to': day};
  }

  Future<Object?> read(String action, Data args) async {
    final vault = api.db!;
    final requestStatus = args['status'];
    switch (action) {
      case 'identify':
        return api.user;
      case 'appearance':
        return api.darkMode.value ? 'dark' : 'light';
      case 'home':
        final pending = await api.breakPending('attendance_pending') != null;
        try {
          return {...await api.home(), 'pending': pending};
        } catch (error) {
          final saved = await vault.read('home');
          return {...?(saved as Data?), 'pending': pending, 'offline': true, 'error': message(error)};
        }
      case 'month':
        final day = args['date'] as String;
        return api.allPages('/attendance', {'from': '${day.substring(0, 7)}-01', 'to': day});
      case 'catalog':
        await recoverGallery();
        final drafts = (await vault.drafts()).map(formView).toList();
        try {
          return {'forms': await api.catalog(), 'drafts': drafts};
        } catch (error) {
          return {'forms': await vault.read('catalog') ?? [], 'drafts': drafts, 'error': message(error)};
        }
      case 'history':
        final range = period(args);
        final results = await Future.wait([
          api.allPages('/attendance', range),
          api.allPages('/attendance/corrections'),
          api.allPages('/reports', range),
        ]);
        return {'sessions': results[0], 'corrections': results[1].where((row) => row['work_date'] == range['from']).toList(),
          'reports': results[2], 'pending': await api.breakPending('correction_pending') != null};
      case 'atk':
        final result = await Future.wait<Object>([
          api.allPages('/atk/items'),
          api.get('/atk/requests', {if (requestStatus is String && requestStatus.isNotEmpty) 'status': requestStatus}),
        ]);
        return {'items': result[0], 'requests': result[1], 'pending': await vault.read('atk_pending') != null};
      case 'atk-page':
        return api.get('/atk/requests', {
          'page': args['page'],
          if (requestStatus is String && requestStatus.isNotEmpty) 'status': requestStatus,
        });
      case 'report':
        return api.get('/reports/' + validId(args['id']));
      case 'proof':
        final bytes = await download(validId(args['id']));
        return compute(thumbnail, Uint8List.fromList(bytes));
      default:
        throw const FormatException('Tindakan tidak tersedia.');
    }
  }

  Future<Object?> change(String action, Data args) async {
    switch (action) {
      case 'logout':
        await api.logout();
        return null;
      case 'break':
        return recordBreakWithCamera(context,api,args['expected'] as String?);
      case 'set-appearance':
        final mode = args['mode'];
        if (mode != 'light' && mode != 'dark') throw const FormatException('Pilih tampilan terang atau gelap.');
        await api.setDarkMode(mode=='dark');
        return mode;
      case 'correction':
        return sendPending('correction_pending', '/attendance/corrections', args);
      case 'atk-submit':
        return sendPending('atk_pending', '/atk/requests', args);
      case 'form-open':
        return openForm(args);
      case 'form-revise':
        return revise(validId(args['id']));
      case 'form-file':
      case 'form-remove':
      case 'form-save':
      case 'form-submit':
        return editForm(action, args);
      default:
        throw const FormatException('Tindakan tidak tersedia.');
    }
  }

  String validId(Object? id) {
    if (id is! String || !RegExp(r'^[0-9A-Za-z]{26}$').hasMatch(id)) {
      throw const FormatException('Data yang dipilih tidak valid.');
    }
    return id;
  }

  Future<Data> sendPending(String key, String endpoint, Data args) async {
    final vault = api.db!;
    final isCorrection = key == 'correction_pending';
    final existing = isCorrection ? await api.breakPending(key) : await vault.read(key);
    final bodyKey = isCorrection ? 'p' : 'payload';
    final previousBody = existing == null
        ? null
        : existing[bodyKey] ?? (isCorrection ? null : existing['body']);
    final body = previousBody ?? args;
    final requestKey = (existing?['key'] as String?) ?? api.uuid.v4();
    if (existing == null) {
      await vault.put(key, {'key': requestKey, bodyKey: body});
    }
    try {
      final response = await api.post(endpoint, body, requestKey);
      await vault.remove(key);
      return response;
    } on DioException catch (error) {
      if ([403, 404, 409, 422].contains(error.response?.statusCode)) await vault.remove(key);
      rethrow;
    }
  }

  Data formView(Data value) => {
    'id': value['client_draft_id'],
    'form': value['form'],
    'date': value['work_date'],
    'values': value['payload'],
    'pending': value['pending'] != null,
    'revision': value['report_id'] != null,
    'retained': value['retained'],
    if (value['file'] != null)
      'proof': {'name': value['filename'], 'capture': value['capture']},
  };

  Future<Data> openForm(Data args) async {
    final vault = api.db!;
    final id = args['id'];
    final Data next;
    if (id != null) {
      final saved = await vault.read('draft:$id');
      if (saved == null) throw const FormatException('Draf tidak ditemukan.');
      next = Data.from(saved);
    } else {
      final type = validId(args['type']);
      final forms = (await vault.read('catalog') as List?) ?? const [];
      final source = forms.cast<Map>().where((form) => form['type_id'] == type).firstOrNull
          ?? await api.get('/activity-types/$type/form');
      next = {'form': source, 'payload': <String, dynamic>{},
        'client_draft_id': api.uuid.v4(), 'work_date': dayWita()};
    }
    draft = next;
    return formView(next);
  }

  Future<Data> revise(String id) async {
    final report = await api.get('/reports/$id');
    if (report['status'] != 'Perlu revisi') throw const FormatException('Laporan tidak sedang dikembalikan untuk revisi.');
    final localId = report['client_draft_id'];
    final existing = await api.db!.read('draft:$localId');
    if (existing != null) {
      draft = Data.from(existing);
    } else {
      final version = (report['revisions'] as List).first as Map;
      final next = <String, dynamic>{
        'form': {'id': version['form_id'], 'fields': version['fields'], 'type_id': report['type_id'], 'label': report['label']},
        'payload': Data.from(version['payload']), 'client_draft_id': localId, 'report_id': id,
        'version': report['version'], 'work_date': report['work_date'],
      };
      if (version['file_id'] != null) {
        next['file'] = await api.db!.keepBytes(await download(validId(version['file_id'])));
        next['capture'] = version['capture'];
        next['filename'] = switch (version['mime']) {'application/pdf' => 'bukti.pdf', 'image/png' => 'bukti.png', _ => 'bukti.jpg'};
      }
      await api.saveDraft(next);
      draft = next;
    }
    return formView(draft!);
  }

  Future<List<int>> download(String id) async =>
      (await api.http.get<List<int>>('/files/$id/download', options: Options(responseType: ResponseType.bytes))).data!;

  Future<Object?> editForm(String action, Data args) async {
    final value = draft;
    if (value == null || value['client_draft_id'] != args['id']) {
      throw const FormatException('Buka kembali formulir sebelum melanjutkan.');
    }
    final vault = api.db!;
    if (value['pending'] == null) {
      final input = Data.from(args['values'] ?? {});
      final fields = value['form']['fields'] as List;
      value['payload'] = <String, dynamic>{
        for (final field in fields)
          if (field['type'] != 'evidence' && input.containsKey(field['key']))
            (field['key'] as String): input[field['key']],
      };
      if (value['report_id'] == null) value['work_date'] = args['date'];
    } else if (action != 'form-submit') {
      throw const FormatException('Coba lagi pengiriman sebelumnya sebelum mengubah draf.');
    }

    switch (action) {
      case 'form-save':
        await api.saveDraft(value);
        return formView(value);
      case 'form-file':
        await api.saveDraft(value);
        await chooseFile(value, args['kind'] as String);
        return formView(value);
      case 'form-remove':
        final old = value.remove('file') as String?;
        value.remove('filename');
        value.remove('capture');
        await api.saveDraft(value);
        await vault.discardFile(old);
        return formView(value);
      case 'form-submit':
        try {
          final result = await api.sendDraft(value);
          draft = null;
          return {'report': result};
        } on DioException catch (error) {
          if (error.response?.data is Map && error.response?.data['code'] == 'FORM_VERSION_STALE') {
            await api.migrateForm(value);
            return {'form': formView(value)};
          }
          return {'form': formView(value), 'error': message(error)};
        }
      default:
        throw const FormatException('Tindakan tidak tersedia.');
    }
  }

  Future<void> chooseFile(Data value, String kind) async {
    final vault = api.db!;
    String stored, name;
    Data? capture;
    if (kind == 'camera') {
      if (!mounted) return;
      final photo = await Navigator.of(context).push<FieldPhoto>(MaterialPageRoute(
        builder: (_) => FieldCamera(api: api, label: value['form']['label'] as String),
      ));
      if (photo == null) return;
      stored = await vault.keepBytes(photo.bytes);
      name = 'foto-kegiatan.jpg';
      capture = photo.capture;
    } else if (kind == 'pdf') {
      final selection = await FilePicker.platform.pickFiles(type: FileType.custom, allowedExtensions: ['pdf']);
      final file = selection?.files.single;
      if (file?.path == null) return;
      stored = await vault.keep(File(file!.path!));
      name = file.name;
      capture = {'source': 'pdf'};
    } else if (kind == 'gallery') {
      await vault.put('picker_draft', value['client_draft_id']);
      try {
        final file = await ImagePicker().pickImage(source: ImageSource.gallery, maxWidth: 1800, imageQuality: 85);
        if (file == null) return;
        stored = await vault.keep(File(file.path));
        name = file.name;
        capture = {'source': 'gallery'};
      } finally {
        await vault.remove('picker_draft');
      }
    } else {
      throw const FormatException('Pilih sumber bukti yang valid.');
    }
    final old = value['file'] as String?;
    value.addAll({'file': stored, 'filename': name, 'capture': capture});
    await api.saveDraft(value);
    await vault.discardFile(old);
  }

  Future<void> recoverGallery() async {
    final vault = api.db!;
    final id = await vault.read('picker_draft');
    if (id == null) return;
    try {
      final recovered = await ImagePicker().retrieveLostData();
      final files = recovered.files;
      final saved = await vault.read('draft:$id');
      if (saved != null && files != null && files.isNotEmpty) {
        final value = Data.from(saved);
        final previous = value['file'] as String?;
        final file = files.first;
        value.addAll({'file': await vault.keep(File(file.path)), 'filename': file.name, 'capture': {'source': 'gallery'}});
        await api.saveDraft(value);
        await vault.discardFile(previous);
      }
    } finally {
      await vault.remove('picker_draft');
    }
  }

  @override
  Widget build(BuildContext context) {
    final dark = Theme.of(context).brightness == Brightness.dark;
    final canvas = dark ? const Color(0xff131e2a) : Colors.white;
    final icons = dark ? Brightness.light : Brightness.dark;
    return AnnotatedRegion<SystemUiOverlayStyle>(
    value: SystemUiOverlayStyle(
      statusBarColor: Colors.transparent, statusBarIconBrightness: icons,
      systemNavigationBarColor: canvas, systemNavigationBarIconBrightness: icons,
    ),
    child: PopScope<Object?>(
      canPop: false,
      onPopInvokedWithResult: (popped, _) {
        if (!popped) {
          final view = channel;
          if (view == null || setupError != null) {
            SystemNavigator.pop();
          } else {
            view.invokeMethod<void>('back');
          }
        }
      },
      child: Scaffold(
        backgroundColor: canvas,
        body: SafeArea(
          child: setupError == null
            ? AndroidView(viewType: 'kotabaru/monitoring-ui', onPlatformViewCreated: connect)
            : Center(child: Padding(padding: const EdgeInsets.all(20), child: Text(setupError!))),
        ),
      ),
    ),
    );
  }
}

String? thumbnail(Uint8List bytes) {
  final source = image.decodeImage(bytes);
  if (source == null) return null;
  final preview = source.width <= 720 && source.height <= 720
      ? source
      : (source.width >= source.height ? image.copyResize(source, width: 720) : image.copyResize(source, height: 720));
  return 'data:image/jpeg;base64,${base64Encode(image.encodeJpg(preview, quality: 72))}';
}
