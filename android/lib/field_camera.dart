import 'dart:async';
import 'dart:io';
import 'dart:typed_data';

import 'package:camera/camera.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart' show DeviceOrientation;
import 'package:geolocator/geolocator.dart';
import 'package:intl/intl.dart';
import 'package:timezone/timezone.dart' as tz;

import 'client.dart';
import 'field_photo_stamp.dart';

class FieldPhoto {
  const FieldPhoto(this.bytes, this.capture, [this.faceBytes]);
  final Uint8List bytes;
  final Data? capture;
  final Uint8List? faceBytes;
}

String captureLabel(DateTime time) {
  final wita = tz.TZDateTime.from(time,tz.getLocation('Asia/Makassar'));
  return DateFormat('EEEE, d MMM yyyy  HH:mm:ss','id').format(wita)+' WITA';
}

Future<Data?> recordBreakWithCamera(BuildContext context, Client api, String? action) async {
  if (await api.breakPending('attendance_pending') != null) return api.event();
  if (action == null) throw const FormatException('Tidak ada foto istirahat tertunda.');
  final status = await api.get('/attendance/today');
  if (!((status['available'] as List).contains(action)) || !isBreak(action)) {
    throw const FormatException('Status istirahat telah berubah. Periksa tindakan yang tersedia.');
  }
  if (!context.mounted) return null;
  final verify = status['face_required'] == true;
  final photo = await Navigator.of(context).push<FieldPhoto>(MaterialPageRoute(
    builder: (_) => FieldCamera(api: api, face: verify, restProof: true, label: names[action]!),
  ));
  if (photo == null || !context.mounted) return null;
  final grant = verify ? await api.verifyFace(action, status, photo.faceBytes!) : null;
  return api.event(action:action,state:status,faceGrant:grant,capture:photo.capture,photo:photo.bytes);
}

class FieldCamera extends StatefulWidget {
  const FieldCamera({super.key,this.face=false,this.restProof=false,required this.label,required this.api});
  final Client api;
  final bool face;
  final bool restProof;
  final String label;
  @override State<FieldCamera> createState()=>_FieldCameraState();
}

class _FieldCameraState extends State<FieldCamera> with WidgetsBindingObserver {
  late final CaptureClock clock = CaptureClock(widget.api.fieldClock);
  CameraController? camera;
  StreamSubscription<Position>? locations;
  Timer? tick;
  Position? position;
  FieldPhoto? photo;
  String? error;
  String locationNote='Mencari lokasi…';
  bool taking=false;
  bool opening=false;
  bool locating=false;
  int generation=0;
  bool get trackLocation => !widget.face || widget.restProof;

  @override
  void initState(){
    super.initState();WidgetsBinding.instance.addObserver(this);
    unawaited(startCamera());
    if(trackLocation){
      unawaited(clock.refreshIfNeeded());
      tick=Timer.periodic(const Duration(seconds:1),(_){if(mounted && photo==null)setState((){});});
    }
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state){
    if(state==AppLifecycleState.paused){
      generation++;
      final old=camera;camera=null;
      if(old!=null)unawaited(old.dispose());
      unawaited(locations?.cancel());locations=null;position=null;
    }else if(state==AppLifecycleState.resumed && camera==null && photo==null){
      unawaited(startCamera());
    }
  }

  Future<void> startCamera() async {
    await open();
    if(mounted && trackLocation && camera!=null && locations==null) await findLocation();
  }

  Future<void> open()async{
    if(opening)return;opening=true;
    final tag=generation;
    CameraController? device;
    try{
      final cameras=await availableCameras();
      final direction=widget.face?CameraLensDirection.front:CameraLensDirection.back;
      final matches=cameras.where((x)=>x.lensDirection==direction);
      if(matches.isEmpty)throw const FormatException('Kamera yang diperlukan tidak tersedia.');
      device=CameraController(matches.first,ResolutionPreset.high,enableAudio:false);
      await device.initialize();
      if(!mounted || generation!=tag){await device.dispose();return;}
      setState((){camera=device;error=null;});
    }catch(_){
      if(device!=null && device!=camera)await device.dispose();
      if(mounted)setState(()=>error='Kamera tidak tersedia. Periksa izin kamera.');
    }finally{
      opening=false;
      if(mounted && generation!=tag && WidgetsBinding.instance.lifecycleState==AppLifecycleState.resumed && camera==null && photo==null)unawaited(startCamera());
    }
  }

  Future<void> findLocation()async{
    if(locating)return;locating=true;
    try{
      if(!await Geolocator.isLocationServiceEnabled()){
        if(mounted)setState(()=>locationNote='GPS tidak aktif');return;
      }
      var permission=await Geolocator.checkPermission();
      if(permission==LocationPermission.denied)permission=await Geolocator.requestPermission();
      if(!mounted)return;
      if(permission==LocationPermission.denied || permission==LocationPermission.deniedForever){
        setState(()=>locationNote='Izin lokasi tidak tersedia');return;
      }
      locations=Geolocator.getPositionStream(locationSettings:const LocationSettings(accuracy:LocationAccuracy.high)).listen(
        (p){if(mounted)setState(()=>position=p);},
        onError:(Object _){if(mounted)setState(()=>locationNote='Lokasi tidak tersedia');},
      );
    }catch(_){if(mounted)setState(()=>locationNote='Lokasi tidak tersedia');}
    finally{locating=false;}
  }

  Position? currentFix(DateTime time){
    final p=position;
    if(p==null || p.timestamp.difference(time).abs()>const Duration(seconds:30) || p.accuracy<=0 ||
        !p.accuracy.isFinite || !p.latitude.isFinite || !p.longitude.isFinite || (widget.restProof && p.isMocked))return null;
    return p;
  }

  String locationText(Position? p)=>p==null?locationNote:
    p.latitude.toStringAsFixed(5)+', '+p.longitude.toStringAsFixed(5)+'  +/- '+p.accuracy.toStringAsFixed(0)+' m';

  DeviceOrientation captureOrientation(CameraController device) {
    final sensed = device.value.deviceOrientation;
    if (sensed == DeviceOrientation.landscapeLeft ||
        sensed == DeviceOrientation.landscapeRight) {
      return sensed;
    }
    return MediaQuery.orientationOf(context) == Orientation.landscape
        ? DeviceOrientation.landscapeLeft
        : sensed;
  }

  Future<void> take()async{
    final device=camera;
    if(taking || device==null || !device.value.isInitialized)return;
    setState(()=>taking=true);
    XFile? file;
    try{
      final time=DateTime.now().toUtc();
      final shutter = clock.elapsed;
      final p=trackLocation?currentFix(time):null;
      if (trackLocation) unawaited(clock.refreshIfNeeded());
      if(widget.restProof && (p==null || p.accuracy>100)){
        if(mounted)setState(()=>error='Tunggu GPS dengan akurasi 100 m atau lebih baik.');
        return;
      }
      final orientation = captureOrientation(device);
      final landscapeRotation = switch (orientation) {
        DeviceOrientation.landscapeLeft => 270,
        DeviceOrientation.landscapeRight => 90,
        _ => null,
      };

      await device.lockCaptureOrientation(orientation);
      late final (XFile, List<String>) shot;
      try {
        final capture = device.takePicture().then((image) {
          file = image;
          return image;
        });
        final stamp = trackLocation
            ? photoStampLines(local: time, network: clock.timeAt(shutter), position: p)
            : Future<List<String>>.value(const []);
        shot = await (capture, stamp).wait;
      } finally {
        if (identical(camera, device)) {
          try {
            await device.unlockCaptureOrientation();
          } on CameraException {
            // A completed capture stays usable if the camera closes.
          }
        }
      }

      final (captured, stamp) = shot;
      final raw = await captured.readAsBytes();
      final bytes = await encodeFieldPhoto(
        raw,
        size: widget.restProof ? 1024 : 1440,
        lines: stamp,
        landscapeRotation: landscapeRotation,
        restProof: widget.restProof,
      );
      final faceBytes = widget.restProof && widget.face
          ? await encodeFieldPhoto(raw, size: 1440, landscapeRotation: landscapeRotation)
          : null;
      final meta=trackLocation?<String,dynamic>{'source':'camera','captured_at':time.toIso8601String(),
        if(p!=null)...{'lat':p.latitude,'lon':p.longitude,'accuracy':p.accuracy,'fix_at':p.timestamp.toUtc().toIso8601String()}}:null;
      if(mounted)setState((){photo=FieldPhoto(bytes,meta,faceBytes);error=null;});
    }catch(_){if(mounted)setState(()=>error='Foto belum berhasil diambil. Coba lagi.');}
    finally{
      final tmp=file;
      if(tmp!=null){try{await File(tmp.path).delete();}on FileSystemException{/* Temporary camera file may already be gone. */}}
      if(mounted)setState(()=>taking=false);
    }
  }

  @override
  void dispose(){
    WidgetsBinding.instance.removeObserver(this);
    tick?.cancel();
    unawaited(locations?.cancel());unawaited(camera?.dispose());
    super.dispose();
  }

  void retake() {
    setState(() => photo = null);
    if (camera == null) unawaited(startCamera());
  }

  @override
  Widget build(BuildContext context) {
    final device = camera;
    final captured = photo;
    final now = DateTime.now().toUtc();
    final fix = currentFix(now);
    final ready = device?.value.isInitialized == true;
    final capturedFix = captured?.capture?['accuracy'] as num?;
    final capturedAt = DateTime.tryParse(captured?.capture?['captured_at']?.toString() ?? '');
    final accuracy = captured != null ? capturedFix : fix?.accuracy;
    final strongGps = accuracy != null && accuracy <= 100;
    final gpsLabel = accuracy == null ? 'GPS belum siap' : (strongGps ? 'GPS aktif' : 'Akurasi rendah');
    final gpsText = captured != null
        ? (capturedFix == null
            ? 'Lokasi belum terekam pada foto'
            : '${(captured.capture!['lat'] as num).toStringAsFixed(5)}, '
              '${(captured.capture!['lon'] as num).toStringAsFixed(5)} · ±${capturedFix.toStringAsFixed(0)} m')
        : locationText(fix);
    return cameraScreen(device, captured, ready, strongGps, gpsLabel, gpsText, capturedAt ?? now);
  }

  Widget cameraScreen(CameraController? device, FieldPhoto? captured, bool ready, bool gps,
      String gpsLabel, String coordinates, DateTime stamp) {
    const deep = Color(0xff10283e);
    final local = tz.TZDateTime.from(stamp, tz.getLocation('Asia/Makassar'));
    final time = '${DateFormat('d MMM yyyy · HH:mm:ss', 'id').format(local)} WITA';
    final message = error ?? (gps
        ? (widget.restProof && widget.face ? 'Arahkan wajah ke kamera. Waktu dan lokasi tercantum pada bukti.' : 'Waktu dan koordinat tercantum pada bukti.')
        : (widget.restProof ? 'Aktifkan lokasi presisi dan tunggu GPS sebelum mengambil foto.' : 'Koordinat dicantumkan saat GPS tersedia.'));
    final review = captured != null;
    final buttonShape = RoundedRectangleBorder(borderRadius: BorderRadius.circular(12));
    final preview = DecoratedBox(
      decoration: BoxDecoration(border: Border.all(color: const Color(0x25ffffff)), borderRadius: BorderRadius.circular(18)),
      child: ClipRRect(borderRadius: BorderRadius.circular(18), child: Stack(fit: StackFit.expand, children: [
        const ColoredBox(color: Color(0xff233c4c)),
        if (captured != null)
          Image.memory(captured.bytes, fit: BoxFit.contain, semanticLabel: 'Foto dengan cap waktu dan lokasi')
        else if (ready) Center(child: CameraPreview(device!))
        else if (error == null) const Center(child: CircularProgressIndicator(color: Color(0xffbfe9dc))),
        if (!review) const DecoratedBox(decoration: BoxDecoration(gradient: LinearGradient(
          begin: Alignment.topCenter, end: Alignment.bottomCenter,
          colors: [Color(0x55071523), Colors.transparent, Colors.transparent, Color(0xb5071523)],
          stops: [0, .24, .56, 1],
        ))),
        if (!review) const CustomPaint(painter: _CameraCorners()),
        Positioned(top: 12, left: 12, child: DecoratedBox(
          decoration: BoxDecoration(color: gps ? const Color(0xffe3f2ed) : const Color(0xfffff0d2), borderRadius: BorderRadius.circular(18)),
          child: Padding(padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 6), child: Row(children: [
            cameraGlyph('map-pin', 13, gps ? const Color(0xff065449) : const Color(0xff754d13)),
            const SizedBox(width: 4),
            Text(review && !gps ? 'Lokasi belum tercatat' : gpsLabel, style: TextStyle(
              color: gps ? const Color(0xff065449) : const Color(0xff754d13), fontSize: 11, fontWeight: FontWeight.w700,
            )),
          ])),
        )),
        if (!review) Positioned(left: 10, right: 10, bottom: 10, child: DecoratedBox(
          decoration: BoxDecoration(color: const Color(0xe80d2336), borderRadius: BorderRadius.circular(11)),
          child: Padding(padding: const EdgeInsets.all(10), child: Column(
            crossAxisAlignment: CrossAxisAlignment.start, children: [
              Row(children: [
                cameraGlyph('clock-3', 15, const Color(0xfff5f9fc)),
                const SizedBox(width: 6),
                Expanded(child: Text(time, style: const TextStyle(color: Color(0xfff5f9fc), fontSize: 12, fontWeight: FontWeight.w700))),
              ]),
              Padding(padding: const EdgeInsets.only(left: 21, top: 3),
                child: Text(coordinates, style: const TextStyle(color: Color(0xffd2e3ec), fontSize: 10.5))),
            ],
          )),
        )),
      ])),
    );
    final controls = Column(mainAxisSize: MainAxisSize.min, children: [
      Text(message, textAlign: TextAlign.center, style: const TextStyle(color: Color(0xffd2e4ee), fontSize: 11)),
      const SizedBox(height: 8),
      if (captured != null) Wrap(
        alignment: WrapAlignment.center,
        spacing: 8,
        runSpacing: 8,
        children: [
          OutlinedButton.icon(
            style: OutlinedButton.styleFrom(shape: buttonShape, minimumSize: const Size(0, 46), textStyle: const TextStyle(fontFamily: 'PrototypeInter', fontSize: 12.5, fontWeight: FontWeight.w700), backgroundColor: const Color(0xff263e55),
              foregroundColor: const Color(0xfff4fafc), side: const BorderSide(color: Color(0xff4c6276))),
            onPressed: retake, icon: cameraGlyph('rotate-ccw', 17, const Color(0xfff4fafc)), label: const Text('Ambil ulang'),
          ),
          FilledButton.icon(
            style: FilledButton.styleFrom(shape: buttonShape, minimumSize: const Size(0, 46), textStyle: const TextStyle(fontFamily: 'PrototypeInter', fontSize: 12.5, fontWeight: FontWeight.w700), backgroundColor: const Color(0xffbfe9dc), foregroundColor: const Color(0xff114338)),
            onPressed: () => Navigator.pop(context, captured), icon: cameraGlyph('check', 17, const Color(0xff114338)), label: const Text('Gunakan foto'),
          ),
        ],
      ) else if (error != null && !ready)
        TextButton(onPressed: startCamera, child: const Text('Coba lagi', style: TextStyle(color: Colors.white)))
      else ...[
        DecoratedBox(
          decoration: BoxDecoration(shape: BoxShape.circle, border: Border.all(color: const Color(0xfff4fafc), width: 2)),
          child: Padding(padding: const EdgeInsets.all(7), child: SizedBox(width: 52, height: 52, child: IconButton(
            tooltip: 'Ambil foto', onPressed: ready && !taking && (!widget.restProof || gps) ? take : null,
            style: IconButton.styleFrom(backgroundColor: Colors.white, foregroundColor: deep),
            icon: taking ? const CircularProgressIndicator(strokeWidth: 2) : cameraGlyph('camera', 23, deep),
          ))),
        ),
        const SizedBox(height: 4),
        const Text('Ambil foto', style: TextStyle(color: Color(0xfff5f9fc), fontSize: 11.5, fontWeight: FontWeight.w700)),
        if (!gps) TextButton.icon(
          onPressed: () async {
            await locations?.cancel();
            locations = null;
            position = null;
            await findLocation();
          },
          icon: cameraGlyph('refresh-cw', 14, const Color(0xffeef9f6)),
          label: const Text('Coba lagi GPS', style: TextStyle(color: Color(0xffeef9f6), fontSize: 12)),
        ),
      ],
    ]);
    final theme = Theme.of(context);
    return Theme(data: theme.copyWith(textTheme: theme.textTheme.apply(fontFamily: 'PrototypeInter')), child: Scaffold(
      backgroundColor: deep,
      appBar: AppBar(
        backgroundColor: deep, foregroundColor: Colors.white, toolbarHeight: 57, titleSpacing: 0,
        leadingWidth: 59,
        leading: Center(child: IconButton(
          tooltip: 'Kembali',
          onPressed: () {
            if (review) {
              retake();
            } else {
              Navigator.pop(context);
            }
          },
          icon: cameraGlyph('arrow-left', 20, Colors.white),
        )),
        bottom: const PreferredSize(preferredSize: Size.fromHeight(1), child: Divider(height: 1, color: Color(0x15ffffff))),
        title: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(review ? 'Tinjau foto' : (widget.restProof ? 'Foto istirahat' : 'Kamera kegiatan'), style: const TextStyle(fontFamily: 'PrototypeManrope', fontSize: 17, fontWeight: FontWeight.w700, letterSpacing: -.37)),
          Text(widget.label, overflow: TextOverflow.ellipsis, style: const TextStyle(color: Color(0xffc1d3e2), fontSize: 11)),
        ]),
      ),
      body: SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(14, 13, 14, 12),
          child: OrientationBuilder(builder: (_, orientation) {
            if (orientation == Orientation.landscape) {
              return Row(children: [
                Expanded(child: preview),
                const SizedBox(width: 14),
                SizedBox(
                  width: 190,
                  child: Center(child: SingleChildScrollView(child: controls)),
                ),
              ]);
            }
            return Column(children: [
              Expanded(child: preview),
              const SizedBox(height: 11),
              controls,
            ]);
          }),
        ),
      ),
    ));
  }

  Widget cameraGlyph(String name, double size, Color color) => Image.asset(
    'assets/monitoring_camera/$name.png', width: size, height: size,
    color: color, colorBlendMode: BlendMode.srcIn, excludeFromSemantics: true,
  );
}

class _CameraCorners extends CustomPainter {
  const _CameraCorners();

  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()..color = const Color(0xbaffffff)..strokeWidth = 2;
    for (final x in [.20, .80]) {
      for (final y in [.24, .72]) {
        final point = Offset(size.width * x, size.height * y);
        canvas.drawLine(point, point + Offset(x < .5 ? 17 : -17, 0), paint);
        canvas.drawLine(point, point + Offset(0, y < .5 ? 17 : -17), paint);
      }
    }
  }

  @override
  bool shouldRepaint(_CameraCorners oldDelegate) => false;
}
