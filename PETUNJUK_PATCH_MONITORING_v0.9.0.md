# Patch Monitoring BPR v0.9.0

Ekstrak ZIP ke folder utama proyek **v0.8.0** yang berisi `backend/` dan `android/`. Cadangkan berkas yang sebelumnya Anda sunting sendiri sebelum menggabungkan perubahan.

## Laporan kegiatan

1. Dari `backend/`, jalankan `php artisan optimize:clear`. Untuk instalasi dalam container, buat dan deploy ulang image backend.
2. Setelah server menerima laporan kegiatan, petugas langsung melihat status **Tercatat**. Kepala tim dapat membuka laporan dan bukti melalui **Lihat detail** sesuai akses timnya.
3. Laporan lama yang berstatus **Dikirim** atau **Disetujui** tampil sebagai **Tercatat**. Laporan lama yang sudah dikembalikan dengan status **Perlu revisi** bisa diperbaiki dan dikirim ulang. Catatan keputusan lama tersedia pada riwayat versi.

## Build Android dan iPhone

Bangun ulang aplikasi dengan alamat HTTPS API yang dipakai instalasi Anda. Ganti URL contoh dengan alamat sebenarnya.

Android dari folder utama proyek di PowerShell

```powershell
.\tools\build-android.ps1 -ApiUrl 'https://monitoring.example.com/api/v1'
```

iPhone dari folder `android/` pada Mac yang sudah mengatur signing di Xcode

```sh
flutter pub get
dart run build_runner build
flutter devices
flutter run -d ID_IPHONE --dart-define=API_BASE_URL=https://monitoring.example.com/api/v1
```

Lihat `docs/IOS.md` dari patch v0.7.0 untuk pengaturan signing dan distribusi.

## Uji kamera di ponsel

1. Aktifkan rotasi otomatis pada Android atau buka kunci orientasi pada iPhone.
2. Buka kamera **Mulai istirahat**, putar ponsel ke kiri dan ke kanan, lalu ambil foto landscape. Coba kembali ke portrait dan pilih **Ambil ulang**. Ulangi pada **Selesai istirahat** dan kamera **Kegiatan**.
3. Pastikan pratinjau dan foto yang tersimpan memiliki orientasi yang tepat. Periksa cap waktu WITA dan lokasi pada foto. Untuk laporan kegiatan, pastikan Dashboard dan Riwayat menampilkan status **Tercatat** setelah pengiriman.
