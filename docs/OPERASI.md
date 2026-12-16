# Instalasi server, pencadangan dan pemulihan

## Pemasangan manual di Windows

Persiapkan database dan backend/.env mengikuti README.md. Jalankan dari folder backend/.

~~~powershell
composer install
php artisan key:generate
php artisan config:clear
composer prepare-db
php artisan migrate --seed
npm install
npm run build
php artisan route:list --path=api/v1
~~~

Panggil key:generate hanya pada instalasi baru dengan APP_KEY kosong. Simpan composer.lock, package-lock.json, pubspec.lock, migrasi paket yang diterbitkan dan versi wrapper hasil build berhasil. Instalasi berikutnya memakai composer install, npm ci, dan flutter pub get --enforce-lockfile. Lakukan composer check-platform-reqs. Modul PHP di Apache dan CLI harus sama. Aktifkan mod_rewrite jika memakai ops/xampp-vhost.conf.example dan sesuaikan DocumentRoot ke backend/public. Untuk unggahan 5 MB, atur upload_max_filesize setidaknya 5M dan post_max_size minimal 7M, lalu restart Apache atau PHP-FPM.

## Host operasional khusus monitoring

Pasang kode pada host monitoring terpisah. Siapkan MariaDB, PHP-FPM 8.5, Nginx serta HTTPS BPR. Gunakan akun basis data terbatas dan storage/app/private di luar web root. Gunakan APP_ENV=production, APP_DEBUG=false, APP_URL HTTPS, SESSION_SECURE_COOKIE=true, DB_QUEUE_RETRY_AFTER=150 dan PILOT_PASSWORD kosong. Pisahkan APP_KEY, pengguna basis data, host dan data dari pilot. Jalankan migrasi dan seed katalog setelah meninjau hasil UAT. Buat admin awal secara interaktif dengan `php artisan monitoring:admin alamat-email nama-pengguna`. Admin membuat akun berikutnya dari panel.

Pasang hasil build tema, pastikan bootstrap/cache dan storage dapat ditulis pengguna proses, jalankan `php artisan config:cache`. Contoh Nginx dan unit systemd tersedia di ops/. Sesuaikan path, socket dan pengguna sesuai host. Jalankan scheduler sebagai layanan terkelola. Cek /up, login, waktu server, pemakaian disk dan umur backup terakhir. Bukti dan XLSX disajikan lewat pemeriksaan akun pada setiap unduhan.

## Backup dan simulasi restore

ops/backup.sh membutuhkan Bash, systemd, mariadb-dump, GNU tar/coreutils dan age. Gunakan di host monitoring tersendiri sesuai nama unit yang ditentukan dalam skrip. Sediakan file konfigurasi MariaDB privat dengan bagian [client] untuk kredensial backup dan izin 600. Tentukan BACKEND_DIR, DB_NAME, DB_OPTIONS, BACKUP_DIR, AGE_RECIPIENT dan WEB_UNIT lewat lingkungan. File .env, APP_KEY dan kunci privat age disimpan tersendiri di penyimpanan organisasi yang dibatasi aksesnya. Pakai hak akses layanan agar proses PHP CLI dapat membaca/menulis storage setelah operasi.

Skrip menjeda akses tulis dan worker, mencadangkan database bersama bukti, memuat checksum di dalam arsip, mengenkripsi ke penerima age dan menyalakan layanan kembali. Jadwalkan pada jendela yang disetujui. Salin arsip terenkripsi ke lokasi pemulihan terpisah. Tentukan retensi dan frekuensi bersama BPR.

Pulihkan ke instance uji kosong dan direktori kerja baru. Gunakan `age -d -i KUNCI_PRIVAT -o backup.tar.gz ARSIP.age`, lalu ekstrak di folder pemulihan privat. Dari folder itu jalankan `sha256sum -c SHA256SUMS`. Impor monitoring.sql ke database pemulihan kosong dengan klien MariaDB. Salin isi private/ ke backend/storage/app/private milik instance pemulihan. Atur .env instance itu dengan APP_KEY cadangan serta kredensial DB pemulihan, lalu jalankan config:clear. Cocokkan jumlah laporan, revisi dan bukti; cek login, satu file dari tiap tim, istirahat, ATK, dan rekap Excel. Catat durasi serta tanggal backup yang dapat dipulihkan. Sasaran usulan TRD ialah RPO 24 jam dan RTO 4 jam, untuk dibuktikan pada host pilihan.
