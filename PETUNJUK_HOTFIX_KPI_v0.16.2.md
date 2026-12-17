# Hotfix v0.16.2 Error 500 pada dashboard KPI

Hotfix ini dipasang di atas **v0.16.1 Dashboard KPI Adaptif**. Penyebabnya ada pada template grafik. Blade menangkap perintah PHP satu baris dan blok berikutnya sebagai satu blok sehingga variabel grafik gagal diproses. Hotfix merapikan kedua blok PHP pada template tersebut.

1. Ekstrak ZIP ke akar proyek yang berisi folder `backend`. Timpa berkas `backend/resources/views/panel/kpi/comparison.blade.php`.
2. Di terminal proyek, jalankan perintah ini.

~~~sh
cd backend
php artisan view:clear
~~~

3. Buka lagi menu **KPI**.

Jika halaman masih mengembalikan kode 500, lihat entri terbaru di `backend/storage/logs/laravel.log` setelah membuka halaman KPI.
