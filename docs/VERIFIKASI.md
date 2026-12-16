# Pemeriksaan dan uji penerimaan

Jalankan `php tools/check-domain.php` dari folder backend untuk memeriksa aturan urutan dan durasi istirahat. Pembaruan v0.6.0 juga memakai pemeriksaan migrasi pada basis data uji, kompilasi Blade, transaksi ATK, dan pembacaan workbook hasil ekspor.

## Jalankan pemeriksaan produk

Pada instalasi pengembangan, jalankan composer prepare-db dan composer test dari backend/. Suite memakai SQLite :memory: secara default. Untuk verifikasi row lock dan kompatibilitas produksi, siapkan database kosong khusus bernama monitoring_bpr_test, lalu atur DB_CONNECTION=mysql, DB_DATABASE=monitoring_bpr_test dan kredensial uji pada lingkungan proses. Tes menggunakan RefreshDatabase. Jalankan tes Android dari docs/ANDROID.md. Workflow GitHub Actions dapat dipicu secara manual di repositori yang telah diisi proyek. Job web menguji MariaDB dan job Android menghasilkan APK pilot debug jika build berhasil.

| Skenario | Bukti yang harus diperoleh pada pilot |
|---|---|
| UAT-01 Istirahat | Mulai dan akhiri istirahat dengan dua foto berlokasi. Putuskan koneksi setelah kirim lalu coba lagi. Periksa satu event per transaksi. Ajukan koreksi dan periksa jam asli serta keputusan. |
| UAT-02 Katalog | Login tiga akun petugas. Masing-masing hanya melihat formulir timnya. Kolom nasabah survei muncul saat memilih Survei. |
| UAT-03 Draf | Muat katalog, simpan draf dan foto/PDF, matikan jaringan, tutup aplikasi, buka kembali dan kirim setelah tersambung. Cocokkan satu laporan dan satu bukti. |
| UAT-04 Reviu | Minta revisi dengan alasan, kirim perbaikan, setujui. Periksa versi lama, catatan, dan status terbaru. |
| UAT-05 ATK | Ajukan barang, setujui sebagai Admin, kemudian cocokkan selisih stok dengan mutasi dan rekap Excel. Pastikan pengajuan yang ditolak tidak mengurangi stok. |
| UAT-06 Akses dan versi | Uji akun kepala tim lain pada URL bukti maupun ekspor, token dicabut, publikasi formulir baru, pembacaan versi lama dan penyesuaian draf offline. |
| UAT-07 Distribusi dan pemulihan | Pasang APK di HP minimum memakai data seluler; cocokkan XLSX dengan filter panel; uji pemulihan database dan checksum bukti pada host lain. |

Pengujian tambahan sebelum operasional: dua perangkat bersamaan, unggahan terputus, pindah tim, kedaluwarsa token, performa pada volume pilot, instalasi versi baru APK dan pemulihan kunci. Catat versi toolchain, lockfile, hasil aktual serta keputusan PIC.
