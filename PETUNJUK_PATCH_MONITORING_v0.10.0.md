# Patch Rekap Istirahat v0.10.0

Ekstrak ZIP ke folder utama Monitoring BPR **v0.9.0** yang berisi `backend/`. Cadangkan berkas yang Anda edit sendiri sebelum menggabungkan perubahan. Dari folder `backend/`, jalankan `php artisan optimize:clear`. Untuk instalasi berbasis container, buat dan deploy ulang image web.

Di halaman **Istirahat**, sesi dikelompokkan per tanggal dari yang terbaru. Setiap sesi memuat petugas, tim, jam mulai dan selesai, durasi, status, serta tombol **Lihat detail** untuk membuka bukti foto. Pada ruang yang sempit, informasi satu sesi ditata vertikal.

Tampilan awal memuat **tujuh hari kalender terakhir** dalam WITA. Pilih **Dari** dan **Sampai** untuk mengganti periode. Bagian **tanggal tanpa sesi sesuai filter** dapat dibuka untuk melihat tanggal kosong. **Unduh Excel Istirahat** memakai seluruh rentang dan filter yang dipilih.

Uji rekap dapat dijalankan dari folder `backend/` dengan `vendor/bin/phpunit --filter test_break_recap`.
