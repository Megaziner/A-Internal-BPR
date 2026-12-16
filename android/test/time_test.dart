import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:monitoring_petugas/client.dart';
import 'package:monitoring_petugas/field_camera.dart' show captureLabel;
import 'package:timezone/data/latest.dart' as tz;
void main(){
  setUpAll(() async {
    tz.initializeTimeZones();
    await initializeDateFormatting('id');
  });
  test('Jam server UTC ditampilkan sebagai WITA 24 jam',(){
    expect(timeWita('2026-12-08T23:14:00+00:00'),'07:14');
    expect(timeWita('2026-12-09T08:30:00Z'),'16:30');
  });
  test('Stempel kamera mengikuti perubahan tanggal WITA', () {
    final stamp = captureLabel(DateTime.utc(2026, 12, 8, 23, 14));
    expect(stamp, startsWith('Rabu, 9 '));
    expect(stamp, endsWith('07:14:00 WITA'));
  });
}
