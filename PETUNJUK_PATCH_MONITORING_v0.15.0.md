# Patch v0.15.0 — Pengaturan KPI dan dashboard

Patch ini dipasang di atas **v0.14.0 KPI dan Portal iPhone**. Jika paket v0.14.0 belum dipasang, pasang paket tersebut terlebih dahulu.

## Pasang pada salinan uji

1. Cadangkan database dan folder aplikasi.
2. Ekstrak ZIP ke akar proyek yang berisi folder `backend`. Salin berkas patch ke lokasi yang sama.
3. Jalankan dari akar proyek.

~~~sh
cd backend
php artisan migrate
php artisan optimize:clear
~~~

Gunakan database uji untuk meninjau perubahan. Jika perlu membatalkan pemasangan, pulihkan database dan folder aplikasi dari cadangan yang sama.

## Kelola indikator

Masuk sebagai **Admin**. Buka **Pengaturan KPI**, pilih **PDM** atau **Kredit**, lalu pilih bulan. Tekan **Tambah indikator**. Pilih cara menghitung realisasi dan centang **Jadikan KPI aktif** untuk mengikutsertakannya di dashboard dan KPI Saya.

| Sumber realisasi | Contoh pengaturan |
| --- | --- |
| Laporan kegiatan | Untuk Kredit, pilih **Kegiatan kredit**, **Jumlahkan kolom angka**, kolom **Jumlah debitur**, dan syarat **Kegiatan · Survei**. Laporan survei berisi 3 debitur menambah 3 pada KPI. Cara **Hitung jumlah laporan** akan menghitung laporan tersebut sebagai 1. |
| Laporan Dana Masuk Funding | Untuk PDM, buat indikator **Tabungan** dan **Deposito** dari produk masing-masing. Untuk deposito yang diperpanjang dengan tambahan dana, petugas mengisi nominal tambahannya. |
| Rekap resmi | Untuk Kredit, pilih **Pencairan kredit**, **Jumlah transaksi kredit cair**, atau **Posisi baki debet**. Untuk PDM, tersedia **Nasabah baru**. Tekan **Impor data** pada baris indikator yang menggunakan rekap. |
| Gabungan indikator | Untuk **Total DPK**, pilih **Tabungan** dan **Deposito** dengan satuan Rp. Target dan realisasi dijumlahkan dari kedua indikator. Admin dapat menonaktifkan kartu Tabungan dan Deposito sambil membiarkannya menjadi sumber Total DPK. |

- **Ubah** mengelola nama, sumber, dan cara hitung. Perubahan berlaku pada bulan yang dipilih. Bulan berikutnya yang belum dikelola mengikuti aturan terakhir. Bulan yang sudah memiliki pengaturan sendiri mengikuti aturan bulan tersebut.
- **Atur target** menyimpan target per petugas untuk bulan yang dipilih. Target bulan baru perlu diisi terpisah. Untuk gabungan, isi target pada setiap indikator sumber. Kosongkan nilai untuk menghapus target petugas pada bulan itu.
- **Nonaktifkan** menyembunyikan indikator dari dashboard. **Hapus** menghapus draf yang belum digunakan dan mengarsipkan indikator yang ada riwayat atau keterkaitan. **Pulihkan** mengembalikan indikator dengan status nonaktif.
- Saat migrasi, Total DPK dan Baki Debet bawaan pada periode lama tersedia sebagai indikator yang bisa dikelola. Supaya paket yang pernah dipilih bisa ditinjau, Admin dapat mengoreksi status masing-masing indikator pada tim terkait.

## Impor rekap

Pilih **Impor data** lalu **Unduh format CSV** untuk mendapatkan susunan kolom. Simpan sebagai CSV UTF-8 atau XLSX, maksimal 2.500 baris per berkas. Gunakan `username_petugas` yang sesuai dengan akun pada tim dan tanggal yang tertera. Tulis nominal dalam rupiah penuh. Gunakan nilai pada lembar pertama saat memakai XLSX.

| Jenis rekap | Header |
| --- | --- |
| Pencairan dan jumlah kredit cair | `tanggal,username_petugas,referensi,nominal` |
| Posisi baki debet | `tanggal,username_petugas,nominal` |
| Nasabah baru | `tanggal,username_petugas,referensi` |

Pencairan dan jumlah kredit cair membaca rekap transaksi yang sama. Impor sekali melalui salah satu indikator. Pakai satu referensi unik per transaksi atau nasabah, sesuai jenis rekap. Untuk baki debet, gunakan satu baris per petugas pada setiap tanggal posisi. Sistem menampilkan posisi terbaru pada periode tersebut.

## Lihat hasil

Buka **KPI** atau tekan **Lihat pencapaian**. Pilih tim dan bulan. Kartu menampilkan realisasi, target, persentase, dan sisa target. Pilih indikator dan petugas untuk melihat grafik pembanding dan tren. Tekan **Lihat sumber realisasi** untuk membuka rincian laporan atau baris rekap.

Petugas melihat indikator aktif timnya pada **KPI Saya** di portal `/petugas`. Aplikasi Android yang sudah menggunakan KPI membaca perhitungan yang sama dari server.

## Cek pemasangan lokal

Dari folder `backend`, jalankan `php artisan view:cache` untuk memeriksa kompilasi Blade dan `composer test -- --filter Kpi` pada lingkungan uji. Skenario yang disertakan mencakup pemilihan sumber sesuai tim, target per bulan, arsip, total gabungan, dan saldo impor.
