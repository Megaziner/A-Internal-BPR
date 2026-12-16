import 'package:flutter_test/flutter_test.dart';
import 'package:image/image.dart' as img;
import 'package:intl/date_symbol_data_local.dart';
import 'package:timezone/data/latest.dart' as tz;

import 'package:monitoring_petugas/field_photo_stamp.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUpAll(() async {
    tz.initializeTimeZones();
    await initializeDateFormatting('id');
  });

  test('uses WITA on both timestamp lines and shows missing GPS', () async {
    final capture = DateTime.utc(2026, 12, 16, 4, 3, 18);
    expect(
      await photoStampLines(local: capture, network: capture, position: null),
      [
        'Network: 16 Des 2026 12.03.18 WITA',
        'Local: 16 Des 2026 12.03.18 WITA',
        'Lokasi belum tersedia',
      ],
    );
  });

  test(
    'reports an unavailable clock without substituting device time',
    () async {
      final clock = CaptureClock(() async => null);
      await clock.refreshIfNeeded();
      final lines = await photoStampLines(
        local: DateTime.utc(2026, 12, 16, 4),
        network: clock.timeAt(clock.elapsed),
        position: null,
      );
      expect(lines.first, 'Network: Belum tersinkron');
      expect(lines[1], 'Local: 16 Des 2026 12.00.00 WITA');
    },
  );

  test('prints the stamp inside the photo dimensions', () async {
    final image = img.Image(width: 720, height: 480);
    img.fill(image, color: img.ColorRgb8(39, 48, 60));
    final raw = img.encodeJpg(image);
    final plain = await encodeFieldPhoto(raw, size: 512);
    final stamped = await encodeFieldPhoto(
      raw,
      size: 512,
      lines: [
        'Network: 16 Des 2026 12.03.18 WITA',
        'Local: 16 Des 2026 12.03.18 WITA',
        '3°14′55,542″S 116°13′21,042″E',
      ],
    );
    final result = img.decodeJpg(stamped)!;
    expect((result.width, result.height), (512, img.decodeJpg(plain)!.height));
    expect(stamped, isNot(orderedEquals(plain)));
    expect(result.getPixel(511, 4).r, lessThan(50));
  });

  test(
    'rotates portrait pixels toward either landscape side before stamping',
    () async {
      final portrait = img.Image(width: 240, height: 360);
      img.fill(portrait, color: img.ColorRgb8(32, 32, 32));
      img.fillRect(
        portrait,
        x1: 0,
        y1: 0,
        x2: 239,
        y2: 79,
        color: img.ColorRgb8(230, 30, 30),
      );
      final raw = img.encodeJpg(portrait);

      for (final rotation in [90, 270]) {
        final stamped = await encodeFieldPhoto(
          raw,
          size: 360,
          landscapeRotation: rotation,
          lines: ['Local: 16 Des 2026 12.03.18 WITA'],
        );
        final photo = img.decodeJpg(stamped)!;
        expect((photo.width, photo.height), (360, 240));
        final expectedRedX = rotation == 90 ? 340 : 20;
        final expectedDarkX = rotation == 90 ? 20 : 340;
        expect(photo.getPixel(expectedRedX, 120).r, greaterThan(190));
        expect(photo.getPixel(expectedDarkX, 120).r, lessThan(65));
      }

      final unrotated = img.decodeJpg(await encodeFieldPhoto(raw, size: 360))!;
      expect((unrotated.width, unrotated.height), (240, 360));
    },
  );

  test('respects EXIF that already puts camera pixels in landscape', () async {
    final portrait = img.Image(width: 240, height: 360);
    img.fill(portrait, color: img.ColorRgb8(32, 32, 32));
    img.fillRect(
      portrait,
      x1: 0,
      y1: 0,
      x2: 239,
      y2: 79,
      color: img.ColorRgb8(230, 30, 30),
    );
    portrait.exif.imageIfd.orientation = 6;
    final raw = img.encodeJpg(portrait);

    final photo = img.decodeJpg(
      await encodeFieldPhoto(raw, size: 360, landscapeRotation: 270),
    )!;
    expect((photo.width, photo.height), (360, 240));
    expect(photo.getPixel(340, 120).r, greaterThan(190));
    expect(photo.getPixel(20, 120).r, lessThan(65));
  });
}
