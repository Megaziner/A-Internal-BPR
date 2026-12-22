import 'dart:async';
import 'dart:math' as math;
import 'dart:typed_data';
import 'dart:ui' as ui;

import 'package:flutter/foundation.dart';
import 'package:flutter/painting.dart';
import 'package:geocoding/geocoding.dart' as geocoding;
import 'package:geolocator/geolocator.dart';
import 'package:image/image.dart' as img;
import 'package:intl/intl.dart';
import 'package:timezone/timezone.dart' as tz;

import 'field_photo_pixels.dart';

class CaptureClock {
  CaptureClock(this.readServer);

  final Future<DateTime?> Function() readServer;
  final Stopwatch _watch = Stopwatch()..start();
  DateTime? _sample;
  Duration _sampleAt = Duration.zero;
  Future<void>? _refresh;

  Duration get elapsed => _watch.elapsed;

  Future<void> refreshIfNeeded() {
    if (timeAt(elapsed) != null) return Future<void>.value();
    return _refresh ??= _refreshClock().whenComplete(() {
      _refresh = null;
    });
  }

  Future<void> _refreshClock() async {
    final sentAt = elapsed;
    try {
      final sample = await readServer().timeout(const Duration(seconds: 3));
      final receivedAt = elapsed;
      if (sample == null) return;
      _sampleAt = sentAt + (receivedAt - sentAt) ~/ 2;
      _sample = sample;
    } catch (_) {
      // The photo retains its device timestamp when the server is unreachable.
    }
  }

  DateTime? timeAt(Duration at) {
    final offset = at - _sampleAt;
    return offset.abs() <= const Duration(minutes: 5)
        ? _sample?.add(offset)
        : null;
  }
}

String _stampTime(DateTime time) {
  final wita = tz.TZDateTime.from(time, tz.getLocation('Asia/Makassar'));
  return '${DateFormat('d MMM yyyy HH.mm.ss', 'id').format(wita)} WITA';
}

String _dms(double degrees, String positive, String negative) {
  final millis = (degrees.abs() * 3600000).round();
  final wholeDegrees = millis ~/ 3600000;
  final minutes = millis ~/ 60000 % 60;
  final seconds = (millis % 60000 / 1000)
      .toStringAsFixed(3)
      .padLeft(6, '0')
      .replaceAll('.', ',');
  final hemisphere = degrees < 0 ? negative : positive;
  return '$wholeDegrees°${minutes.toString().padLeft(2, '0')}′$seconds″$hemisphere';
}

Future<List<String>> _address(Position position) async {
  try {
    final places = await geocoding.placemarkFromCoordinates(
      position.latitude,
      position.longitude,
    );
    if (places.isEmpty) return const [];
    final place = places.first;
    final lines = <String>{};
    for (final component in [
      place.subLocality,
      place.locality,
      place.subAdministrativeArea,
      place.administrativeArea,
    ]) {
      final clean = component?.trim();
      if (clean != null && clean.isNotEmpty) lines.add(clean);
    }
    return lines.toList();
  } catch (_) {
    return const [];
  }
}

Future<List<String>> photoStampLines({
  required DateTime local,
  required DateTime? network,
  required Position? position,
}) async {
  final p = position;
  final address = p == null
      ? const <String>[]
      : await _address(p)
            .timeout(const Duration(seconds: 3), onTimeout: () => const []);
  return [
    'Network: ${network == null ? 'Belum tersinkron' : _stampTime(network)}',
    'Local: ${_stampTime(local)}',
    if (p == null) 'Lokasi belum tersedia',
    if (p != null)
      '${_dms(p.latitude, 'N', 'S')} ${_dms(p.longitude, 'E', 'W')}',
    ...address,
    if (p != null &&
        !p.isMocked &&
        p.altitude.isFinite &&
        p.altitudeAccuracy > 0)
      'Altitude: ${p.altitude.toStringAsFixed(1).replaceAll('.', ',')} m',
    if (p != null &&
        !p.isMocked &&
        p.speed.isFinite &&
        p.speed >= 0 &&
        p.speedAccuracy > 0)
      'Speed: ${(p.speed * 3.6).toStringAsFixed(1).replaceAll('.', ',')} km/jam',
  ];
}

Future<Uint8List> encodeFieldPhoto(
  Uint8List raw, {
  required int size,
  List<String> lines = const [],
  int? landscapeRotation,
  bool restProof = false,
}) async {
  final prepared = await compute(prepareFieldPhoto, (
    raw: raw,
    size: size,
    landscapeRotation: landscapeRotation,
  ));
  final (width: width, height: height, rgba: rgba) = prepared;
  if (lines.isEmpty) return compute(restProof ? _restJpeg : _jpeg, prepared);

  final pixels = Completer<ui.Image>();
  ui.decodeImageFromPixels(
    rgba,
    width,
    height,
    ui.PixelFormat.rgba8888,
    pixels.complete,
  );
  final source = await pixels.future;
  final shorterSide = math.min(width, height);
  final padding = (shorterSide * .022).clamp(6.0, 24.0).toDouble();
  final painter = TextPainter(
    text: TextSpan(
      text: lines.join('\n'),
      style: TextStyle(
        fontFamily: 'PrototypeInter',
        fontSize: (shorterSide * .030).clamp(10.0, 38.0).toDouble(),
        color: const ui.Color(0xffffffff),
        height: 1.18,
        shadows: const [
          ui.Shadow(
            color: ui.Color(0xdd000000),
            blurRadius: 3,
            offset: ui.Offset(1, 1),
          ),
        ],
      ),
    ),
    textAlign: TextAlign.right,
    textDirection: ui.TextDirection.ltr,
    maxLines: 12,
    ellipsis: '…',
  );
  try {
    final availableWidth = math.max(1.0, width - padding * 2);
    painter.layout(minWidth: availableWidth, maxWidth: availableWidth);
    final recorder = ui.PictureRecorder();
    final canvas = ui.Canvas(recorder)
      ..drawImage(source, ui.Offset.zero, ui.Paint());
    final top = math.max(0.0, height - padding - painter.height);
    painter.paint(canvas, ui.Offset(padding, top));
    final picture = recorder.endRecording();
    try {
      final stamped = await picture.toImage(width, height);
      try {
        final output = await stamped.toByteData(
          format: ui.ImageByteFormat.rawRgba,
        );
        if (output == null)
          throw const FormatException('Foto bercap tidak dapat dibuat.');
        return await compute(restProof ? _restJpeg : _jpeg, (
          width: width,
          height: height,
          rgba: output.buffer.asUint8List(),
        ));
      } finally {
        stamped.dispose();
      }
    } finally {
      picture.dispose();
    }
  } finally {
    painter.dispose();
    source.dispose();
  }
}

img.Image _photoFromPixels(FieldPhotoPixels pixels) {
  // A fresh image also removes original EXIF data.
  return img.Image.fromBytes(
    width: pixels.width,
    height: pixels.height,
    bytes: pixels.rgba.buffer,
    bytesOffset: pixels.rgba.offsetInBytes,
    order: img.ChannelOrder.rgba,
  );
}

Uint8List _jpeg(FieldPhotoPixels pixels) {
  final photo = _photoFromPixels(pixels);
  final jpeg = img.encodeJpg(photo, quality: 86);
  return jpeg.length <= 1500 * 1024 ? jpeg : img.encodeJpg(photo, quality: 74);
}

Uint8List _restJpeg(FieldPhotoPixels pixels) {
  final photo = _photoFromPixels(pixels);
  var jpeg = img.encodeJpg(photo, quality: 78);
  for (final quality in [66, 55]) {
    if (jpeg.length <= 200 * 1024) break;
    jpeg = img.encodeJpg(photo, quality: quality);
  }
  if (jpeg.length > 1500 * 1024) {
    throw const FormatException('Ukuran foto terlalu besar. Ambil foto ulang.');
  }
  return jpeg;
}
