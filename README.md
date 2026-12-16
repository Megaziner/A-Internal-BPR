# Monitoring Petugas BPR Kotabaru

Proyek pilot untuk petugas PKB, Kredit dan PDM. Petugas bekerja melalui aplikasi Android Flutter. Kepala tim, manajemen dan admin menggunakan dashboard Laravel/Filament. Waktu operasional ditampilkan dalam WITA. Gunakan database dan host monitoring tersendiri. Server CBS tidak digunakan.

## Mulai di Windows dengan XAMPP

1. Ekstrak seluruh arsip, misalnya ke C:/Kerja/monitoring-bpr. Siapkan PHP **8.5.x** pada CLI dan Apache, MariaDB 10.11, Composer 2, Node.js 24 dan npm. Cek dengan `where.exe php`, `php -v`, `php --ini`, `composer --version` dan `node -v`. Aktifkan pdo_mysql, mbstring, intl, zip, gd, fileinfo dan XML. Pengujian otomatis lokal juga memakai pdo_sqlite. Kolasi aplikasi adalah utf8mb4_unicode_ci.
2. Jalankan MariaDB XAMPP. Di phpMyAdmin buat basis data **monitoring_bpr** berkolasi utf8mb4_unicode_ci. Buat pengguna database khusus dengan hak pada basis data ini. Untuk pengguna lokal, samakan host akun MariaDB dengan DB_HOST.
3. Salin `backend/.env.example` menjadi `backend/.env`. Isi DB_USERNAME, DB_PASSWORD dan PILOT_PASSWORD (sandi uji yang Anda tentukan sendiri, minimal 12 karakter). Pertahankan APP_ENV=local. Bila sandi mengandung spasi atau #, apit nilai dengan tanda kutip ganda. Biarkan APP_KEY kosong untuk pemasangan pertama.
4. Dari PowerShell di folder utama jalankan `.\tools\setup-pilot.ps1`. Skrip memasang paket, menyiapkan migrasi resmi library, membuat APP_KEY, mengisi data contoh dan membangun tema. Instalasi pertama memerlukan internet. Bila kebijakan PowerShell kantor membatasi skrip, lihat perintah manual di docs/OPERASI.md.
5. Pada terminal pertama buka folder backend dan jalankan `php artisan serve --host=127.0.0.1 --port=8000`. Buka **http://127.0.0.1:8000/panel/ringkasan**. Untuk tugas berkala jalankan `php artisan schedule:work` pada terminal terpisah.
6. Untuk uji melalui HP, ikuti docs/ANDROID.md. Jalankan proses server dan tunnel di PC monitoring selama petugas menguji melalui data seluler.

## Akun pilot

Akun dibuat saat seeding lokal apabila PILOT_PASSWORD telah diisi. Semua akun berikut memakai sandi pilot yang Anda tentukan. Mengulangi seeder mempertahankan sandi akun yang sudah ada.

| Kanal | Login | Contoh fungsi |
|---|---|---|
| Android | petugas.pkb, petugas.kredit, petugas.pdm | Istirahat berfoto, koreksi, draf, laporan kegiatan, dan pengajuan ATK |
| Web | kepala.pkb@pilot.test, kepala.kredit@pilot.test, kepala.pdm@pilot.test | Reviu laporan, keputusan koreksi istirahat, dan pengajuan ATK |
| Web | manajemen@pilot.test | Rekap istirahat lintas tim, laporan kegiatan, dan pengajuan ATK |
| Web | admin@pilot.test | Akun, penugasan, jenis kegiatan, editor formulir, persediaan dan rekap ATK |

## Coba satu alur lengkap

1. Di Android masuk sebagai **petugas.kredit**, ambil foto untuk **Mulai istirahat** dan foto baru untuk **Selesai istirahat**. Pastikan lokasi dan waktu WITA terekam.
2. Buka **Kegiatan**, pilih formulir Kredit, lalu isi laporan dengan data uji. Simpan sebagai draf atau kirim bersama bukti.
3. Di web masuk sebagai Kepala Tim Kredit. Buka **Kegiatan** untuk memeriksa, menyetujui, atau meminta revisi. Buka **Istirahat → Unduh Excel** untuk rekap.
4. Di Android ajukan barang melalui **ATK**. Admin memeriksa pengajuan di web. Setelah disetujui, cek perubahan stok dan hasil ekspor melalui **ATK → Unduh Excel**.

## Isi proyek

| Lokasi | Isi |
|---|---|
| backend/ | API Laravel 13, Filament 5, Sanctum, Spatie, PhpSpreadsheet, migrasi, seeder dan pengujian |
| android/ | Flutter, Material 3, Dio, SQLite terenkripsi dengan Drift, formulir dinamis dan penyimpanan privat bukti |
| tools/ | Skrip pemasangan pilot dan build APK untuk Windows |
| ops/ | Contoh virtual host XAMPP, Nginx, worker, scheduler dan pencadangan terenkripsi |
| docs/ | Panduan Android, operasi, kontrak API, skenario UAT, status verifikasi, PRD, TRD, arsitektur dan prototipe |
| .github/workflows/verify.yml | Pemeriksaan manual pada runner terpisah serta build APK pilot debug |

**Status paket** — Distribusi ini berisi kode sumber. Folder dependensi, APK, keystore dan kredensial operasional dihasilkan atau disediakan pada mesin build. Baca docs/VERIFIKASI.md untuk hasil yang sudah diperiksa dan pengujian yang masih diperlukan.
