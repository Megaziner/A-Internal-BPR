# Hotfix instalasi Monitoring Petugas di Chrome Android

Pasang setelah patch Web App Petugas Sesuai Android. Hotfix membundel ikon PNG 192×192 dan 512×512, lalu mengambil manifest dan ikon dari alamat yang sama dengan halaman portal.

1. Ekstrak ZIP ke folder utama proyek agar folder `backend` bergabung dengan proyek.
2. Dari folder `backend`, jalankan `php artisan view:clear`.
3. Buka ulang `https://alamat-aplikasi/petugas` di Chrome Android pada tab biasa. Buka menu **Tambahkan ke layar utama**, lalu pilih **Instal**.
4. Jika opsi itu masih nonaktif, buka `https://alamat-aplikasi/petugas/manifest.webmanifest?v=2` dan `https://alamat-aplikasi/images/petugas-app-192.png` dari Chrome yang sama. Halaman pertama seharusnya menampilkan JSON dan halaman kedua menampilkan ikon. Pesan ngrok atau status 404 menunjukkan resource belum sampai ke browser.

**Buat pintasan** tetap bisa dipakai jika pengguna ingin membuka portal di tab Chrome. Penginstalan sebagai aplikasi menggunakan mode `standalone` dari manifest.
