# Patch Monitoring BPR v0.12.0 · KPI per Tim

## Pasang patch

1. Cadangkan database dan berkas proyek yang pernah disunting. Ekstrak ZIP ke folder utama Monitoring BPR **v0.11.0** yang berisi folder `backend/` dan `android/`.
2. Dari folder `backend/`, jalankan:

   ```sh
   php artisan migrate
   php artisan optimize:clear
   ```

   Gunakan `php artisan migrate --force` pada proses deployment produksi yang memang memerlukan mode tersebut. Migrasi menambahkan tabel periode, indikator, dan target KPI. Pilih deployment backend dengan database yang sama seperti aplikasi saat ini. Untuk instalasi berbasis container, bangun ulang image dan jalankan migrasi pada backend yang dideploy.
3. Bangun ulang Android dan iPhone untuk menampilkan kartu **KPI saya**. Aplikasi versi lama dapat memuat formulir **Dana Masuk Funding (KPI)** melalui menu Kegiatan saat katalog disegarkan.

## Aktifkan KPI Funding

1. Di web sebagai Admin, buka **Manajemen Tim → Atur KPI**. Pilih tim dan bulan, pilih status **Aktif** dan **Tambahkan paket Funding (DPK)**, lalu simpan.
2. Buka indikator **Tabungan** dan **Deposito**. Isi target setiap petugas dalam rupiah penuh. **Total DPK** dihitung dari dua indikator tersebut saat keduanya aktif. Kolom kosong berarti target belum diatur. Target nol dapat dipakai saat petugas memiliki target nol pada salah satu produk.
3. Petugas membuka kegiatan **Dana Masuk Funding (KPI)**, memilih **Tabungan** atau **Deposito**, memilih sumber dana, lalu mengisi nominal. Untuk perpanjangan deposito, isi hanya nominal tambahan dari luar bank pada kolom nominal. Pemindahan internal dan perpanjangan tanpa tambahan memiliki kontribusi KPI nol.
4. Buka **KPI** di web dan pilih tim serta bulan. Begitu laporan berstatus **Tercatat**, rekap menghitung target, realisasi, selisih, persentase, dan Top 5 sesuai tanggal kegiatan dalam WITA. Satu laporan memakai versi terakhirnya. Rekap berasal dari laporan yang dimasukkan petugas.
5. Ketika berganti bulan, pilih **Salin indikator dari periode sebelumnya** jika ingin memakai aturan yang sama. Isi target untuk bulan baru. Setelan dan target bulan terdahulu tersimpan per periode.

## Atur indikator lain

Pada **Tambah indikator**, pilih formulir yang sudah diterbitkan. Masukkan nama dan satuan, lalu pilih **Hitung jumlah laporan** atau **Jumlahkan kolom angka**. Filter pilihan membatasi laporan yang memenuhi satu kondisi. Contoh untuk tim Kredit adalah menghitung laporan dengan jenis **Survei**, atau menjumlahkan **Jumlah debitur** pada laporan Survei. Tombol di bagian target indikator dapat mengaktifkan atau menonaktifkan indikator pada periode tersebut.

Admin mengatur KPI. Kepala tim melihat rekap dalam cakupan timnya. Manajemen melihat rekap tim di web. Petugas melihat capaian pribadi bulan berjalan pada halaman **Hari Ini** di Android atau iPhone.

Untuk rekap, persentase adalah total realisasi dibagi total target. Persentase kosong saat target kosong, target tim belum lengkap, atau total target nol. Ranking Funding memakai persen pencapaian Total DPK, lalu nominal realisasi Total DPK ketika persentasenya sama.

## Build aplikasi

Android, dari folder utama proyek di PowerShell:

```powershell
.\tools\build-android.ps1 -ApiUrl 'https://monitoring.example.com/api/v1'
```

iPhone, dari folder `android/` di Mac yang telah menyiapkan signing di Xcode:

```sh
flutter pub get
dart run build_runner build
flutter devices
flutter run -d ID_IPHONE --dart-define=API_BASE_URL=https://monitoring.example.com/api/v1
```

Pakai alamat HTTPS API yang sudah dipakai aplikasi. Versi baru adalah **0.12.0**.
