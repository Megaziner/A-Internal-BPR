# Patch v0.16.0 Dashboard dan Target KPI

Patch dipasang di atas **v0.15.1 Hapus Jenis dan Perbaikan Editor**. Cadangkan database dan folder aplikasi sebelum mencoba pada salinan instalasi.

1. Ekstrak ZIP ke akar proyek yang berisi folder `backend`.
2. Jalankan dari akar proyek.

~~~sh
cd backend
php artisan migrate
php artisan optimize:clear
~~~

## Dashboard

- Pilih tim, petugas, dan tampilan **Bulanan** atau **Tahunan** pada menu KPI. PDM menampilkan Tabungan, Deposito, Total DPK, dan Nasabah Baru jika indikator tersebut aktif. Papan Kredit menampilkan target dan capaian pencairan, serta jumlah kredit cair dan baki debet jika diaktifkan.
- Kedua tim memakai grafik batang pembanding yang sama. Kuning menunjukkan target dan hijau menunjukkan realisasi. Pilih hingga dua indikator. Masing-masing grafik menggunakan satuan indikatornya. Rekap resmi yang belum tersedia ditampilkan sebagai tanda pisah.
- **Tambah indikator** melalui Pengaturan KPI. Indikator aktif langsung tersedia pada pemilih grafik dan tabel rincian. Untuk menaruhnya di ringkasan, pilih **Kartu prioritas 1–4** pada kolom **Tampilkan di ringkasan**. Pemilihan slot yang telah terpakai mengeluarkan indikator lama dari ringkasan periode tersebut.
- Tampilan tahunan menjumlahkan pencairan dan indikator arus sesuai penugasan petugas dan aturan indikator setiap bulan. Baki debet memakai posisi bertanggal terakhir yang tersedia. Buka realisasi pada tabel Januari–Desember untuk memeriksa sumber per bulan.

## Atur target

Buka **Pengaturan KPI**, pilih tim dan bulan, lalu klik **Atur target** pada indikator sumber. Total indikator gabungan dihitung dari indikator komponennya.

| Cara menetapkan | Penggunaan |
|---|---|
| Bulanan | Target khusus tiap petugas pada bulan terpilih. Jika kosong, sistem mengambil target terjadwal yang berlaku. |
| Tetap setiap bulan | Pilih petugas, nominal, dan bulan mulai. Isi bulan terakhir bila perlu. Aturan baru dengan bulan mulai yang lebih baru menggantikan aturan sebelumnya sejak bulan tersebut. |
| Tahunan | Isi target setahun per petugas. Pilih pembagian merata, isi sendiri 12 alokasi, atau gunakan target tahunan saja. Target posisi seperti baki debet tersedia sebagai target tahunan tanpa pembagian. |

Contoh **Rp250 juta mulai Januari** menghasilkan target Rp3 miliar untuk AO yang aktif selama 12 bulan. Isi **Rp300 juta di Bulanan untuk Juni** sebagai pengecualian. Juli kembali Rp250 juta dan target tahun menjadi Rp3,05 miliar.

Target bulanan yang sudah tersimpan menjadi target khusus pada bulan masing-masing. Target tahunan berlaku pada tahun yang dipilih dan mengambil alih aturan tetap pada tahun itu. Jika memilih pembagian tahunan, target khusus yang sudah ada harus sesuai dengan alokasinya. Target tahunan tanpa pembagian masih dapat ditampilkan bersama target khusus yang ada. Aturan target tetap berlaku kembali di luar tahun dengan target tahunan sesuai tanggal berlakunya.

Android dan portal iPhone membaca target efektif bulanan dari server. Tampilan tahunan dan pengaturan target tersedia di panel web.

## Pengujian lokal

~~~sh
php artisan view:cache
composer test -- --filter 'KpiScheduleTest|KpiManagementTest|TeamKpiTest|KpiSourceTest'
~~~

Uji coba pada salinan database. Untuk pembatalan penerapan dengan riwayat target yang utuh, pulihkan database dan kode dari cadangan yang sama.
