# Patch Rekap Istirahat Monitoring BPR v0.8.0

Terapkan pada proyek yang sudah memakai patch **v0.7.0 Geotag, Rekap, dan iPhone**.

1. Ekstrak ZIP ke folder utama proyek yang berisi `backend/`. Cadangkan berkas yang sudah Anda sunting sendiri sebelum menggabungkan perubahan.
2. Dari folder `backend/`, jalankan `php artisan optimize:clear`. Jika backend berjalan dalam container, build dan deploy ulang image web.
3. Buka menu **Istirahat**. Setiap tanggal mempunyai blok **Petugas**, **Tim**, **Mulai**, **Selesai**, **Durasi**, dan **Status**. Geser tabel ke samping untuk membuka tanggal berikutnya.
4. Tampilan awal menampilkan tujuh hari kalender sampai hari ini dalam WITA. Isi **Dari** dan **Sampai**, lalu pilih **Terapkan** untuk melihat rentang lain. Pilihan **Senin–Jumat** menyaring akhir pekan. **Reset** kembali ke periode awal.
5. Klik status sesi untuk membuka detail dan bukti foto. Semua sesi pada tanggal yang sama ditampilkan berurutan. **Unduh Excel Istirahat** memakai filter yang sedang aktif.

Untuk memeriksa perubahan pada data uji, jalankan `vendor/bin/phpunit --filter test_break_recap` dari folder `backend/`.
