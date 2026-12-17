# Patch v0.14.0 KPI PDM, Kredit, dan Portal Petugas

Patch ini dibuat untuk A-Internal-BPR dengan patch backend v0.13.1, commit GitHub 8736792b730d0ff78ab856b954009d06172fe1e0. Arsip berisi berkas yang ditambahkan atau diganti. Gunakan salinan uji dan cadangkan basis data serta berkas aplikasi sebelum memasangnya di kantor.

## Pemasangan backend

1. Ekstrak ZIP ke folder utama proyek yang berisi **backend/** dan **android/**. Terapkan perubahan ke backend yang dipakai petugas.
2. Dari folder **backend/**, jalankan perintah berikut pada instalasi yang sudah memiliki dependensi Composer.

   ~~~powershell
   php artisan migrate
   php artisan optimize:clear
   php artisan route:list --path=petugas
   ~~~

3. Jika backend dikemas dalam container, bangun ulang image dan jalankan migrasi pada backend yang digunakan. Pada deployment produksi, ikuti prosedur migrasi produksi kantor.
4. Buka dashboard sebagai Admin. Di **Manajemen Tim → Atur KPI**, pilih tim dan bulan. Setel **Aktif**, pilih paket yang sesuai, lalu simpan. Isi target per petugas. Untuk bulan berikutnya, pilihan **Salin indikator dari periode sebelumnya** menyalin aturan indikator. Target diisi untuk bulan baru.

## KPI PDM

- Pilih **Aktifkan Papan DPK PDM dan Nasabah Baru**. Petugas mengirim aktivitas **Dana Masuk Funding (KPI)**. Realisasi mengambil dana baru dari luar bank, termasuk nominal tambahan dari luar bank saat perpanjangan deposito. Pemindahan dana internal dan perpanjangan tanpa tambahan berkontribusi nol.
- Isi target Tabungan dan Deposito per petugas. Total DPK menggunakan jumlah kedua produk. Top 5 memakai persentase Total DPK, lalu nominal realisasi. Dashboard menyediakan grafik per produk dan tautan ke laporan yang membentuk angka.
- Untuk **Nasabah baru**, unggah rekap pembukaan dengan referensi nasabah internal. Referensi yang sama dihitung satu kali. Target jumlah nasabah dapat diisi bila digunakan.

## KPI Kredit

- Pilih **Aktifkan paket Pencairan Kredit**. Unggah rekap kredit yang sudah cair. Satu baris mewakili satu transaksi pencairan dengan referensi unik. Realisasi nominal dijumlahkan per AO. Capaian memakai realisasi dibagi target dan sisa target ditampilkan minimal nol.
- Unggah **Baki debet** per AO dan tanggal posisi. Dashboard memakai satu tanggal posisi terbaru dalam bulan yang dipilih. AO yang belum memiliki data pada tanggal tersebut ditampilkan dengan tanda **—**. Impor ulang saldo untuk AO dan tanggal yang sama memperbarui nilai posisinya.
- Paket menyiapkan **Laporan survei** dan **Debitur disurvei** bila formulir Kredit memakai pilihan Survei dan kolom angka debitur yang sudah tersedia. Indikator aktivitas memakai laporan kegiatan petugas. Angka pencairan memakai rekap transaksi resmi.
- Kolom **Plafon Reg** menunggu definisi kantor. Asumsi KPI Kredit pada patch ini adalah target nominal pencairan per bulan.

## Format impor

Gunakan tombol **Format CSV** di pengaturan KPI. File dapat berupa CSV UTF-8 dengan pemisah koma atau titik koma, atau XLSX dengan data di sheet pertama. Batasnya 2 MB dan 2.500 baris data per file. Gunakan nilai tetap untuk sel sumber, termasuk referensi dengan nol di depan yang perlu diformat sebagai teks.

| Jenis | Urutan header |
|---|---|
| Nasabah baru | tanggal, username_petugas, referensi |
| Pencairan kredit | tanggal, username_petugas, referensi, nominal |
| Baki debet | tanggal, username_petugas, nominal |

Tanggal dapat diisi YYYY-MM-DD, DD/MM/YYYY, atau tanggal Excel. Semua baris harus berada dalam periode yang dipilih. Nominal diisi dalam rupiah penuh. Petugas harus tercatat pada tim di tanggal baris tersebut. Cocokkan kode AO di rekap sumber dengan **username_petugas** yang terdaftar di aplikasi sebelum mengimpor. Referensi nasabah dan pencairan yang sudah tersimpan dapat dikirim ulang dengan isi yang sama. Konflik isi pada referensi yang sama membatalkan impor.

## Portal petugas di iPhone

1. Buka **/petugas** melalui Safari pada alamat HTTPS backend yang dapat dijangkau iPhone. Pada server, atur **APP_URL** sesuai domain HTTPS dan gunakan **SESSION_SECURE_COOKIE=true**.
2. Masuk dengan username dan sandi akun petugas yang sama seperti APK. Uji **Mulai istirahat** dan **Selesai istirahat**. Izinkan kamera dan lokasi dengan Lokasi Presisi, lalu periksa bukti pada panel. Gunakan tanggal dan waktu otomatis di iPhone.
3. Dari Safari, pilih **Bagikan → Tambah ke Layar Utama**. Aktifkan **Buka sebagai App Web** bila opsi tersebut tersedia, lalu tambahkan ikon.
4. Portal menyediakan Hari Ini, KPI Saya beserta sumber realisasi, laporan kegiatan, riwayat dan koreksi, serta pengajuan ATK. Portal menggunakan koneksi ke server dan formulir web online. Jika jaringan terputus saat mengirim, gunakan **Coba kirim lagi** dari layar yang sama agar transaksi memakai pengenal yang sama.

## Pemeriksaan sebelum pilot

Di folder backend uji, jalankan suite berikut dengan SQLite in-memory atau basis data khusus pengujian sesuai konfigurasi proyek.

~~~powershell
composer test
php artisan view:cache
php artisan route:list --path=petugas
~~~

Uji impor file yang sama dua kali, pencairan Rp420 juta dengan target Rp525 juta, posisi baki debet pada dua tanggal, laporan Funding dari petugas, dan akses sumber realisasi lintas tim. Di iPhone kantor, uji izin kamera dan GPS, pengiriman saat koneksi kembali, serta buka portal lewat ikon Layar Utama.
