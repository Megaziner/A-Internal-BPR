# Patch v0.16.1 Tampilan Dashboard KPI

Patch ini dipasang di atas **v0.16.0 Dashboard dan Target KPI**.

1. Ekstrak ZIP ke akar proyek yang berisi folder `backend`.
2. Jalankan dari akar proyek.

~~~sh
cd backend
php artisan optimize:clear
~~~

## Tampilan dashboard

- **Satu KPI aktif** menampilkan tiga kartu ringkas untuk indikator yang sama. Kartu berisi Realisasi, Target, dan Capaian. Grafik berskala ditemani tren harian bila ada perubahan nilai, atau ringkasan status petugas.
- **Dua KPI aktif** menampilkan dua grafik secara otomatis. Pilih **Satu indikator** pada pembanding jika ingin fokus. Kartu mengikuti pilihan tampilan masing-masing indikator.
- **Tiga KPI aktif atau lebih** menampilkan hingga empat indikator pada ringkasan dan paling banyak dua grafik berdampingan. Seluruh indikator aktif bisa dipilih di grafik dan rincian.
- Di **Pengaturan KPI → Ubah → Tampilkan di ringkasan**, pilih **Otomatis sesuai papan tim**, **Grafik dan rincian saja**, atau posisi kartu prioritas. Bila satu indikator masuk ke ringkasan, tampilannya dipecah menjadi tiga kartu. Bila ringkasan belum memiliki indikator, dashboard memberi ringkasan untuk indikator yang sedang dipilih.
- Bila sebagian petugas belum memiliki target, ringkasan memperlihatkan cakupan. Pada tampilan satu indikator, nominal target yang sudah terisi ditampilkan beserta jumlah petugas yang tercakup. Persentase tim ditampilkan ketika target lengkap dan dapat dibandingkan.
- Grafik menggunakan skala dan satuan setiap indikator. Nominal lengkap juga tersedia pada rincian dan saat menunjuk angka pada grafik. Peringkat PDM mengikuti Total DPK saat capaian Total DPK tersedia.

Patch berisi perubahan tampilan dan pemilihan indikator dashboard. Pemasangan cukup dengan menyalin file dan membersihkan cache.

## Pengujian lokal

~~~sh
php artisan view:cache
composer test -- --filter 'KpiBoardLayoutTest|KpiScheduleTest|KpiManagementTest|TeamKpiTest|KpiSourceTest'
~~~

Buka menu KPI untuk tim yang memiliki satu indikator, dua indikator, dan lebih dari empat indikator. Coba juga **Bulanan** dan **Tahunan**, serta ubah lebar jendela untuk memeriksa susunan pada ponsel.
