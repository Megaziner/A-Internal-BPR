# Patch Web App Petugas Bank Kotabaru

Patch ini memakai tampilan aplikasi Android dari `android/assets/monitoring_android.html` sebagai dasar portal `/petugas`. Font, ikon, navigasi, kartu, dan panel bawah berasal dari aset yang sama. Layar masuk, kamera, dan tinjau foto mengikuti mockup yang disepakati. Browser menangani dialog izin, papan ketik, serta pemilih foto dan dokumen.

Basis pemasangan adalah A-Internal-BPR pada commit `c5c51b1` atau versi proyek yang memakai portal `/petugas` dari basis tersebut. Patch dashboard KPI dan hotfix v0.16.2 bisa tetap terpasang bersama patch ini karena berkasnya terpisah.

## Cara memasang

1. Cadangkan berkas proyek yang akan ditimpa.
2. Ekstrak ZIP di direktori utama `A-Internal-BPR` sehingga folder `backend` bergabung dengan folder yang sudah ada. Jika lokasi instalasi langsung berisi `artisan`, salin isi folder `backend` dari ZIP ke lokasi tersebut.
3. Jalankan perintah berikut dari direktori yang berisi `artisan`.

   ```bash
   php artisan route:clear
   php artisan view:clear
   ```

4. Buka `https://alamat-aplikasi/petugas` di browser HP, masuk dengan akun petugas, lalu izinkan kamera dan lokasi saat diminta.

Portal memakai skema database, sesi Laravel, dan logika pengiriman yang ada. CSS, JavaScript, dan font disertakan sebagai aset siap pakai.

## Perilaku di browser

- Draf tersimpan pada browser dan akun yang digunakan. Keluar akun membersihkan draf lokal akun tersebut.
- Untuk istirahat, aplikasi memakai kamera langsung, waktu WITA, dan lokasi dengan akurasi yang memenuhi syarat server. Verifikasi wajah mengikuti pengaturan server.
- Tampilan kamera browser mengikuti susunan mockup. Tombol izin, kamera perangkat, dan pemilih file menyesuaikan sistem operasi serta dukungan browser.
- Jika portal sudah di layar utama, buka ulang ikon setelah pemasangan agar aplikasi mengambil aset versi baru.

## Pemeriksaan

Sintaks PHP dan hasil kompilasi Blade diperiksa. Alur web diuji di Chromium pada 320×620, 393×852, dan 430×932 dengan respons server, kamera, dan lokasi simulasi. Skenario meliputi navigasi, panel tanggal dan jam, tema gelap, foto istirahat, laporan kegiatan, draf, kirim ulang, bukti foto, koreksi, ATK, dan keluar akun.

Uji perangkat iPhone dan Android fisik serta pengujian penuh Laravel perlu dijalankan di instalasi proyek. Tes fitur portal dapat dijalankan pada lingkungan pengujian dengan `php artisan test --filter=OfficerPortalTest`.
