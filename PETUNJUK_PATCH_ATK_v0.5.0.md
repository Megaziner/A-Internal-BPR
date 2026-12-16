# Patch ATK Monitoring Petugas BPR Kotabaru v0.5.0

Gunakan patch ini di atas **v0.4.0 Dashboard, Bukti Istirahat, dan Tema Android**.

## Pemasangan

1. Cadangkan folder proyek dan database.
2. Ekstrak isi ZIP ke akar proyek `E:\Kerja\monitoring-bpr` dan timpa berkas yang namanya sama. Jika backend di-host terpisah, terapkan juga isi folder `backend` dari ZIP pada server tersebut.
3. Jalankan dari PowerShell. Migrasi menambah kolom ATK untuk rekap serta tabel anggaran bulanan. Catatan ATK yang sudah ada tetap dapat digunakan.

```powershell
Set-Location 'E:\Kerja\monitoring-bpr\backend'
php artisan migrate
php artisan route:clear
php artisan view:clear
```

4. Login sebagai Admin, buka menu **ATK**, lalu muat ulang dengan **Ctrl+F5**.
5. Build ulang APK untuk mendapatkan perubahan tampilan dan filter ATK di ponsel. Gunakan URL API yang aktif jika alamat ngrok sudah berubah.

```powershell
Set-Location 'E:\Kerja\monitoring-bpr'
.\tools\build-android.ps1 -ApiUrl 'https://tanned-amplify-enable.ngrok-free.dev/api/v1'
```

## Penggunaan

- **Persediaan ATK** untuk mencari barang, menambah barang, dan menerima stok. Gunakan **Atur** untuk mengisi kategori dan harga acuan. Saat **Tambah stok**, masukkan harga beli per satuan dan nomor nota jika tersedia.
- **Pengajuan ATK** untuk memeriksa barang dan jumlah dari tiap pemohon. Persetujuan langsung mengurangi stok seluruh barang dalam pengajuan. Penolakan membutuhkan alasan. Pemohon melihat status terbaru saat membuka kembali halaman ATK.
- **Riwayat Mutasi** untuk memeriksa stok masuk dan keluar, saldo setelah transaksi, pelaksana, serta waktu WITA.
- **Unduh Excel** untuk memilih tahun rekap. Panel ini juga memuat pengaturan **Anggaran bulanan**. Simpan anggaran sebelum mengunduh rekap jika ingin menyertakannya.
- **Android** memuat katalog dari server yang sama, menampilkan barang dengan stok tersedia dan kategori yang tercatat, serta menyediakan filter status pada **Pengajuan saya**. Kepala Tim dan Manajemen mengajukan lewat web menggunakan akses yang tersedia di proyek.

## Isi rekap Excel

Workbook memakai sembilan lembar dari contoh Anda, dengan nama, urutan, susunan kolom, format, pembekuan panel, dan warna templat. Rumus yang diekspor dapat dihitung ulang di Excel.

| Lembar | Data dari aplikasi |
| --- | --- |
| Panduan | Tahun, tanggal data, dan petunjuk baca |
| Master ATK | Kode, nama, kategori, satuan, harga acuan, dan status stok |
| Master Unit | Tim dan unit yang tercatat pada rekap |
| Anggaran | Anggaran bulanan yang disimpan Admin |
| Input Pemakaian | Satu baris per barang dari pengajuan yang disetujui, menurut tanggal persetujuan WITA |
| Input Pembelian | Stok masuk, harga beli aktual, dan nomor nota |
| Stok Bulanan | Saldo awal, jumlah masuk dan keluar, stok akhir, serta nilai stok per barang |
| Rekap per Unit | Pemakaian, jumlah barang yang diajukan per baris transaksi, jumlah pegawai, dan biaya per pegawai |
| Rekap Bulanan | Anggaran, belanja, pemakaian, sisa anggaran, persen penyerapan, dan nilai stok akhir |

Workbook contoh dipakai sebagai templat format. Untuk menyertakan data historis dari Excel, transaksi perlu dicatat di aplikasi. Harga pada transaksi lama yang belum tercatat ditandai pada kolom pemeriksaan. Jumlah fisik tetap dihitung. Stok awal masuk ke saldo awal dan tanggal laporan mengikuti WITA.

Verifikasi pengembang mencakup render Blade, transaksi ATK di SQLite, dan pemeriksaan nilai, rumus, serta format XLSX. Alur antarmuka Android diperiksa dengan simulasi WebView. Build APK di Windows dan uji perangkat Android masih perlu dijalankan dari proyek Anda.
