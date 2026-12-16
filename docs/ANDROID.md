# Menjalankan dan membagikan aplikasi Android

Gunakan Flutter stable **3.41.9** sebagai baseline skrip build, JDK 17 dan Android SDK dari Android Studio. Jalankan `flutter doctor -v` dan selesaikan komponen Android yang diminta. Flavor pilot dan produksi mempunyai ID aplikasi berbeda. Perangkat uji memerlukan setidaknya Android API 24 atau minimum yang lebih tinggi dari library hasil resolusi.

## URL pilot dengan ngrok

1. Jalankan Laravel pada 127.0.0.1:8000. Dari PC, periksa http://127.0.0.1:8000/up.
2. Siapkan agen ngrok dengan akun uji milik BPR. Jalankan `ngrok http 8000`. Salin alamat HTTPS yang ditampilkan agen. Dengan virtual host contoh Apache, gunakan `ngrok http 8088`.
3. Uji alamat HTTPS dengan akhiran /up dari jaringan seluler. Tetapkan APP_URL di backend/.env ke alamat HTTPS tersebut, tanpa /api/v1. Jalankan `php artisan config:clear`. Untuk pilot HTTPS gunakan SESSION_SECURE_COOKIE=true dan buka dashboard dari URL HTTPS itu. Bila proxy ada pada PC yang sama, TRUSTED_PROXIES=127.0.0.1 hanya mempercayai agen lokal.
4. Siapkan APK dengan URL yang sama ditambah **/api/v1**. Hindari localhost pada APK karena alamat itu menunjuk kembali ke HP. Gunakan data dan foto fiktif pada tunnel. Ngrok memerlukan PC, internet dan agen yang tetap menyala.

## Build uji di Windows

Jalankan dari akar proyek, setelah mengganti URL contoh dengan endpoint pilot Anda.

~~~powershell
.\tools\build-android.ps1 -ApiUrl 'https://alamat-pilot-anda.ngrok-free.app/api/v1'
~~~

Hasil yang diharapkan ada di `android/build/app/outputs/flutter-apk/app-pilot-debug.apk`. APK debug dapat dipasang pada HP uji. Bagikan APK melalui saluran internal BPR yang dipilih. Sambungkan HP lewat USB jika ingin menggunakan `adb install -r PATH_APK`. Saat domain API berubah, buat build untuk URL baru.

## Perintah manual atau Linux

Jalankan dari folder android/ yang berisi pubspec.yaml. Host Gradle, flavor, manifest dan sumber aplikasi berada dalam ZIP. Skrip persiapan hanya mengambil berkas wrapper standar dari Flutter SDK yang terpasang.

~~~sh
flutter precache --android
dart tool/prepare_host.dart
flutter pub get
dart run build_runner build --delete-conflicting-outputs
flutter analyze
flutter test
flutter build apk --debug --flavor pilot --dart-define=API_BASE_URL=https://NAMA-HOST/api/v1
~~~

Kode store.g.dart dibangkitkan dari definisi tabel Drift. Untuk uji penyimpanan di HP, sambungkan perangkat, jalankan `flutter devices`, kemudian `flutter test integration_test/draft_test.dart --flavor pilot -d ID_PERANGKAT`. Kamera dan izin galeri diuji pada HP fisik. Muat katalog tim sekali saat tersambung sebelum membuat draf offline. Presensi memerlukan balasan server; tombol coba lagi menggunakan ID transaksi lama.

## APK bertanda tangan BPR

Buat dan simpan keystore pada lokasi privat BPR. Contoh perintah interaktif: `keytool -genkeypair -v -keystore monitoring-release.jks -alias monitoring -keyalg RSA -keysize 3072 -validity 10000`. Simpan cadangan kunci terpisah. Salin android/android/key.properties.example menjadi android/android/key.properties, isi path absolut, alias dan sandi. Dari akar proyek gunakan skrip build dengan `-Flavor pilot -Release` atau `-Flavor produksi -Release`, disertai URL HTTPS lingkungan terkait. Build rilis memerlukan keystore. Perbarui version dan build number di pubspec.yaml untuk pembaruan aplikasi dengan kunci yang sama.
