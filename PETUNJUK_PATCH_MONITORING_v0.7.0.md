# Patch Monitoring BPR Kotabaru v0.7.0

Patch untuk proyek yang sudah memakai **Pembersihan KPI v0.6.0**. Ekstrak ke folder utama proyek yang berisi `backend/` dan `android/`. Cadangkan berkas yang pernah Anda ubah sendiri sebelum menimpanya. Bila menggunakan Git, periksa hasil ekstraksi dengan `git diff`.

## Web dan API

Dari folder `backend/`, jalankan `php artisan optimize:clear`. Pada instalasi yang biasa memakai cache konfigurasi atau view, bangun ulang cache sesuai prosedur deploy. Bila PHP berjalan dalam container, build dan deploy ulang image. Patch ini bisa dipasang pada skema basis data v0.6.0.

Buka **Istirahat** pada dashboard. Rekap menampilkan satu baris per sesi, dengan filter tanggal, tim, petugas, hari kerja, dan status. Pilih **Lihat detail** untuk melihat foto mulai dan selesai. **Unduh Excel Istirahat** memakai filter aktif dan tetap memuat dua sheet, yaitu matriks per tanggal dan detail sesi.

## Android

Bangun ulang APK dengan alamat API yang digunakan pada lingkungan Anda. Untuk instalasi yang sudah memiliki skrip build sebelumnya:

```powershell
.\tools\build-android.ps1 -ApiUrl 'https://monitoring.example.com/api/v1'
```

Jika menjalankan Flutter langsung dari folder `android/`:

```sh
flutter pub get
dart run build_runner build
flutter build apk --debug --flavor pilot --dart-define=API_BASE_URL=https://monitoring.example.com/api/v1
```

Gunakan APK pilot hasil build. Cap baru berlaku pada foto yang diambil lewat kamera aplikasi. Saat geocode alamat tidak tersedia, koordinat tetap tercetak jika GPS tersedia. Jam Network memakai sampel waktu server, dan Local memakai waktu perangkat. Keduanya ditampilkan dalam WITA. Aktivasi otomatis jam perangkat tetap diperlukan agar validasi waktu foto istirahat berhasil.

## iPhone

Folder `android/ios/` berisi proyek Runner Xcode untuk Flutter. Ikuti [docs/IOS.md](docs/IOS.md) untuk penandatanganan, build, dan pemasangan pada perangkat iPhone. Nama folder Flutter dalam proyek ini tetap `android/`.
