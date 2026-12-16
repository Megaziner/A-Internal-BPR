# Patch Monitoring BPR v0.13.1 · Layout Rekap Istirahat

1. Ekstrak ZIP ke folder utama Monitoring BPR **v0.13.0** yang berisi folder `backend/`.
2. Dari folder `backend/`, jalankan `php artisan optimize:clear`. Untuk instalasi container, deploy kembali backend dengan berkas patch ini.
3. Buka dashboard dan pilih **Istirahat** dari navigasi utama.

Halaman Istirahat memakai sidebar, header, dan menu akun dari dashboard. Filter periode, ringkasan, tabel sesi, tombol **Lihat Foto**, dan **Unduh Excel** berada di area konten. Di layar sempit, navigasi mengikuti tampilan responsif dashboard dan sesi ditata sebagai kartu.

Untuk menguji, buka **Lihat sesi → Lihat Foto**, lalu periksa bukti mulai dan selesai yang tersedia. Tombol **Unduh Excel** mengambil **Rekap Harian** dan **Detail Sesi** berdasarkan filter.
