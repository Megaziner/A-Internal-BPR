import 'dart:convert';
import 'dart:math';
import 'dart:typed_data';
import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:uuid/uuid.dart';
import 'package:timezone/timezone.dart' as tz;
import 'package:intl/intl.dart';
import 'store.dart';

typedef Data = Map<String,dynamic>;
const names={'break_start':'Mulai istirahat','break_end':'Selesai istirahat'};
bool isBreak(Object? action)=>names.containsKey(action);
String dayWita()=>DateFormat('yyyy-MM-dd').format(tz.TZDateTime.now(tz.getLocation('Asia/Makassar')));
String timeWita(String utc)=>DateFormat('HH:mm').format(tz.TZDateTime.from(DateTime.parse(utc),tz.getLocation('Asia/Makassar')));
String message(Object e){
  if(e is DioException){
    final res=e.response?.data;
    if(res is Map){
      final errors=res['errors'];
      if(errors is Map && errors.isNotEmpty)return errors.values.expand((x)=>x is List?x:[x]).join('\n');
      return res['message']?.toString()??'Permintaan ditolak.';
    }
    return 'Belum mendapat konfirmasi dari server. Periksa koneksi lalu coba lagi.';
  }
  return e.toString().replaceFirst('FormatException: ','');
}
class Client extends ChangeNotifier {
  Client(this.base): http=Dio(BaseOptions(baseUrl:base,connectTimeout:const Duration(seconds:12),receiveTimeout:const Duration(seconds:35),
      headers:{'Accept':'application/json','ngrok-skip-browser-warning':'1'}));
  final String base;
  final Dio http;
  final secure=const FlutterSecureStorage();
  final uuid=const Uuid();
  final darkMode=ValueNotifier<bool>(false);
  static const appearanceKey='bpr_appearance';
  Vault? db; Data? user;
  bool ready=false;
  String get prefix=>'bpr_'+base64Url.encode(utf8.encode(base));
  String get sessionKey=>prefix+'_session';
  Future<void> init() async {
    darkMode.value=await secure.read(key:appearanceKey)=='dark';
    final text=await secure.read(key:sessionKey);
    if(text!=null)await _open(jsonDecode(text));
    ready=true;notifyListeners();
  }
  Future<void> setDarkMode(bool enabled) async {
    await secure.write(key:appearanceKey,value:enabled?'dark':'light');
    darkMode.value=enabled;
  }
  Future<void> _open(Data s) async {
    final u=Data.from(s['user']);
    db=await Vault.open(prefix+'_'+u['id'].toString());user=u;
    http.options.headers['Authorization']='Bearer '+s['token'];
  }
  Future<void> login(String name,String pass) async {
    final s=Data.from((await http.post('/auth/login',data:{'username':name,'password':pass,'device':'Android petugas'})).data);
    await _open(s);await secure.write(key:sessionKey,value:jsonEncode(s));notifyListeners();
  }
  Future<void> logout() async {
    try{await http.post('/auth/logout');}on DioException catch(e){if(![401,403].contains(e.response?.statusCode))rethrow;}
    await secure.delete(key:sessionKey);await db?.close();db=null;user=null;http.options.headers.remove('Authorization');notifyListeners();
  }
  Future<DateTime?> fieldClock() async {
    final data = await get('/field-clock');
    return DateTime.tryParse(data['utc']?.toString() ?? '')?.toUtc();
  }
  Future<Data> get(String path,[Data? params]) async => Data.from((await http.get(path,queryParameters:params)).data);
  Future<Data> post(String path,Object p,String key) async => Data.from((await http.post(path,data:p,options:Options(headers:{'Idempotency-Key':key}))).data);
  Future<Data> home() async {
    final value=await get('/home');await db!.put('home',value);return value;
  }
  Future<String> verifyFace(String action,Data state,Uint8List image) async {
    final form=FormData.fromMap({
      'action':action,'attendance_version':state['version'],'work_date':state['work_date'],
      'face':MultipartFile.fromBytes(image,filename:'face.jpg'),
    });
    final reply=await http.post('/attendance/face',data:form);
    return (reply.data as Map)['face_grant'] as String;
  }

  Future<Data?> breakPending(String key) async {
    final vault=db!;
    final entry=await vault.read(key);
    if(entry==null)return null;
    final parameters=entry['p'];
    if(parameters is Map && isBreak(parameters['action']) &&
        (key!='attendance_pending' || (entry['file'] is String && parameters['capture'] is Map))) {
      return Data.from(entry);
    }
    await vault.remove(key);
    await vault.discardFile(entry['file'] as String?);
    return null;
  }

  Future<Data> event({String? action,Data? state,String? faceGrant,Data? capture,Uint8List? photo}) async {
    const pendingKey='attendance_pending';
    final vault=db!;
    var pending=await breakPending(pendingKey);
    if(pending==null){
      if(action==null || state==null || capture==null || photo==null) {
        throw const FormatException('Ambil foto istirahat dengan lokasi dan waktu.');
      }
      final file=await vault.keepBytes(photo);
      pending={'key':uuid.v4(),'file':file,'p':{
        'action':action,'attendance_version':state['version'],'work_date':state['work_date'],
        'capture':capture,if(faceGrant!=null)'face_grant':faceGrant,
      }};
      try {
        await vault.put(pendingKey,pending);
      } catch (_) {
        await vault.discardFile(file);
        rethrow;
      }
    }
    final file=pending['file'] as String;
    final String key=pending['key'];
    final Data parameters=Data.from(pending['p']);
    late final List<int> bytes;
    try {
      bytes=await vault.bytes(file);
    } catch (_) {
      await vault.remove(pendingKey);
      await vault.discardFile(file);
      throw const FormatException('Foto tertunda tidak dapat dibaca. Ambil foto baru.');
    }
    final captureJson=jsonEncode(parameters['capture']);
    Future<Data> submit() => post('/attendance/events', FormData.fromMap({
      ...parameters,
      'capture':captureJson,
      'photo':MultipartFile.fromBytes(bytes,filename:'istirahat.jpg'),
    }), key);

    late final Data response;
    try {
      try {
        response=await submit();
      } on DioException catch(e) {
        if (!_canRetryBreak(e)) rethrow;
        await Future<void>.delayed(Duration(milliseconds: 500 + Random().nextInt(500)));
        response=await submit();
      }
    } on DioException catch(e) {
      if([403,409,413,422].contains(e.response?.statusCode)){
        await vault.remove(pendingKey);
        await vault.discardFile(file);
      }
      rethrow;
    }
    await vault.remove(pendingKey);
    await vault.discardFile(file);
    return response;
  }

  bool _canRetryBreak(DioException error) => switch (error.response?.statusCode) {
    502 || 504 => true,
    null => switch (error.type) {
      DioExceptionType.connectionTimeout || DioExceptionType.sendTimeout ||
      DioExceptionType.receiveTimeout || DioExceptionType.connectionError => true,
      _ => false,
    },
    _ => false,
  };
  Future<List<Data>> catalog() async{
    final types=(await get('/activity-types'))['data'] as List;final all=<Data>[];
    for(final t in types){all.add(await get('/activity-types/'+t['id']+'/form'));}
    await db!.put('catalog',all);return all;
  }
  Future<Data> saveDraft(Data d) async {await db!.put('draft:'+d['client_draft_id'],d);return d;}
  Future<Data> sendDraft(Data d) async {
    final form=d['form'] as Map;
    final values={'work_date':d['work_date'],'client_draft_id':d['client_draft_id'],'type_id':form['type_id'],'form_version_id':form['id'],'payload':jsonEncode(d['payload']),if(d['version']!=null)'version':d['version'],if(d['file']!=null && d['capture']!=null)'capture':jsonEncode(d['capture'])};
    d['pending']??=uuid.v4();await saveDraft(d);
    final body=FormData.fromMap(values);
    if(d['file']!=null)body.files.add(MapEntry('evidence',MultipartFile.fromBytes(await db!.bytes(d['file']),filename:d['filename'])));
    final path=d['report_id']==null?'/reports':'/reports/'+d['report_id']+'/revisions';
    late Data result;
    try{result=await post(path,body,d['pending']);}
    on DioException catch(e){if([403,404,409,413,422].contains(e.response?.statusCode)){d.remove('pending');await saveDraft(d);}rethrow;}
    await db!.remove('draft:'+d['client_draft_id']);await db!.discardFile(d['file']);return result;
  }
  Future<void> migrateForm(Data d) async {
    final old=Data.from(d['form']);final next=await get('/activity-types/'+old['type_id']+'/form');
    final values=Data.from(d['payload']);final mapped=<String,dynamic>{};final retained=Data.from(d['retained']??{});
    for(final f in old['fields']){
      final matches=(next['fields'] as List).where((n)=>n['key']==f['key'] && n['type']==f['type']);
      if(!values.containsKey(f['key']))continue;
      if(matches.isNotEmpty && (f['type']!='choice' || (matches.first['options'] as List).contains(values[f['key']])))mapped[f['key']]=values[f['key']];
      else retained[f['key']]=values[f['key']];
    }
    d['payload']=mapped;d['retained']=retained;d['form']=next;d.remove('pending');await saveDraft(d);
  }
  Future<List<Data>> allPages(String path,[Data? params]) async {
    final out=<Data>[];int page=1;
    while(true){final res=await get(path,{...?params,'page':page});
      out.addAll((res['data'] as List).map((v)=>Data.from(v)));if(page>=(res['meta']['last_page'] as int))return out;page++;
    }
  }
}
