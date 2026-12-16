# Patch Monitoring BPR v0.11.0

Ekstrak ZIP ke folder utama proyek v0.10.0 yang berisi `backend/` dan `android/`. Cadangkan berkas yang Anda sunting sendiri sebelum menimpa berkas proyek.

## Rekap Istirahat di Excel

Dari folder `backend/`, jalankan `php artisan optimize:clear`. Untuk instalasi berbasis container, buat dan deploy ulang image backend.

Di halaman **Istirahat**, pilih periode atau gunakan tujuh hari terakhir, lalu klik **Unduh Excel Istirahat**. Sheet **Rekap Istirahat** menampilkan satu blok untuk setiap tanggal yang lolos filter. Judul tanggal membentang di atas kolom **Mulai**, **Selesai**, dan **Durasi**. Setiap blok juga memiliki kolom **Petugas**, **Tim**, dan **Status**. Sesi pada tanggal yang sama muncul di baris terpisah. Tanggal tanpa sesi memiliki blok kosong. Kolom Selesai dan Durasi tetap kosong selama sesi belum ditutup. Sheet **Detail Istirahat** menyajikan satu sesi per baris.

## Kamera Android dan iPhone

Bangun ulang dan pasang aplikasi **0.11.0**. Ganti alamat contoh dengan URL HTTPS API yang dipakai selama ini.

Di PowerShell, dari folder utama proyek

```powershell
.\tools\build-android.ps1 -ApiUrl 'https://monitoring.example.com/api/v1'
```

Untuk iPhone, dari folder `android/` di Mac yang sudah mengatur signing di Xcode

```sh
flutter pub get
dart run build_runner build
flutter devices
flutter run -d ID_IPHONE --dart-define=API_BASE_URL=https://monitoring.example.com/api/v1
```

Buka kamera **Mulai istirahat**, **Selesai istirahat**, dan **Kegiatan**. Di setiap kamera, ambil foto saat ponsel miring ke kiri dan ke kanan, lalu uji kembali dalam posisi tegak. Aktifkan rotasi otomatis Android atau buka kunci orientasi iPhone agar antarmuka pratinjau ikut berputar. Periksa orientasi JPEG pada **Tinjau foto** dan pada bukti di dashboard. Cap WITA dan lokasi berada di kanan bawah foto setelah foto diorientasikan.
