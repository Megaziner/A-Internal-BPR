# Patch Monitoring Petugas v0.2

Ekstrak isi ZIP ke folder proyek yang berisi backend, android, dan tools. Paket ini menyertakan konfigurasi build Flutter 3.50 dari patch v3. Simpan salinan folder proyek dan basis data sebelum menimpa file. Simpan perubahan Gradle atau tema lokal yang ingin dipertahankan. Proyek tetap menggunakan server monitoring yang terpisah dari CBS.

## Aktifkan rekap dan pembaruan desain

Dari PowerShell di komputer Windows yang sudah menjalankan proyek:

~~~powershell
Set-Location 'E:\Kerja\monitoring-bpr\backend'
php artisan migrate
php artisan optimize:clear
npm run build
~~~

Migrasi menambah tabel dan kolom. Gunakan migrate saja pada database yang telah berisi data. Dashboard **Absensi** memuat matriks nama petugas dan tanggal, jam masuk/pulang, filter tim dan petugas, serta keterangan. Tombol **Unduh Excel Absensi** menghasilkan Jam Masuk, Jam Pulang, dan Detail Absensi dalam satu XLSX. Menu **Istirahat** mempunyai XLSX sendiri yang memuat ringkasan durasi per hari dan rincian setiap sesi. Jika sesi belum ditutup, durasi belum selesai tidak masuk penjumlahan.

Tanggal dan jam absensi memakai WITA. Tampilan rekap mula-mula memakai bulan berjalan sampai hari ini dan Senin–Jumat. Untuk periode lintas bulan, hari Sabtu, Minggu atau jadwal khusus, sesuaikan filter tanggal dan pilihan Senin–Jumat. Rekap mengikuti cakupan penugasan petugas, termasuk riwayat tim. Hari tanpa catatan dibiarkan kosong. Kepala tim dapat memasukkan SAKIT, IZIN, CUTI, SPJ, TURUN, atau TKA secara eksplisit. Makna SPJ, TURUN, dan TKA mengikuti kebijakan kantor. Catatan ini tetap mempertahankan jam asli pada sheet detail.

Terlambat dihitung jika menit jam masuk melebihi batas yang dipasang di backend/.env, misalnya MONITORING_LATE_AFTER=07:40. Angka contoh ini hanya ilustrasi. Tanpa pengaturan tersebut, kolom terlambat menampilkan tanda —. Batas yang dipakai saat ekspor dicetak di workbook. Hari berstatus manual dikecualikan dari hitungan terlambat. Setelah mengedit .env jalankan php artisan config:clear. Excel rekap absensi dan istirahat diunduh langsung melalui panel dan tidak memerlukan worker ekspor kinerja.

## Bangun ulang APK untuk logo dan kamera

Gunakan Flutter stable 3.50, Gradle 9.5.0, AGP 9.3.1, Kotlin 2.4.20 dan Java 17 atau lebih baru sebagaimana patch v3. Dari akar proyek:

~~~powershell
Set-Location 'E:\Kerja\monitoring-bpr'
.\tools\build-android.ps1 -ApiUrl 'https://ALAMAT-PILOT-ANDA/api/v1'
~~~

Paket menambah plugin kamera, GPS, dan pemrosesan gambar. Flutter mengambil dependensi saat build. APK debug hasilnya berada di android/build/app/outputs/flutter-apk/app-pilot-debug.apk. Pertahankan keystore signing pilot yang sama untuk memasang pembaruan di atas APK lama. Menghapus APK lama dapat menghilangkan draf lokal. Jalankan migrasi backend dulu agar aplikasi baru dapat mengirim metadata bukti.

Pada kamera kegiatan, petugas melihat hari, jam WITA, dan status GPS. Saat memotret, waktu dan koordinat terakhir yang masih segar disalin ke foto dan metadata draf. Di dashboard, waktu ponsel tampil terpisah dari waktu server. GPS hilang atau akurasi lebih dari 100 m diberi tanda perlu reviu. Foto galeri dan PDF diberi label sumbernya. Lokasi pengambilan adalah data yang dilaporkan perangkat.

## Aktifkan verifikasi wajah pada pilot lokal

Bagian ini opsional dan memerlukan pemasangan Python serta model secara terpisah. Nilai awal MONITORING_FACE_REQUIRED=false mempertahankan alur presensi lama selama pengujian rekap. Setelah diaktifkan, server menolak tindakan Masuk, Mulai istirahat, Selesai istirahat, dan Pulang tanpa token verifikasi yang berlaku. Koreksi tetap memakai jalur reviu yang sudah ada. Admin mendaftarkan satu foto portrait per petugas dari Pengaturan pada akun petugas terkait.

1. Dari Windows, gunakan Python 3.11 x64. Buat lingkungan virtual di folder face-local dan pasang requirements.txt.
2. Unduh model YuNet dan SFace dari repositori OpenCV Zoo. Untuk masing-masing halaman model, gunakan tombol **Download raw file**. Simpan kedua ONNX di face-local/models.
   - YuNet https://github.com/opencv/opencv_zoo/blob/main/models/face_detection_yunet/face_detection_yunet_2023mar.onnx
   - SFace https://github.com/opencv/opencv_zoo/blob/main/models/face_recognition_sface/face_recognition_sface_2021dec.onnx
3. Siapkan anti-spoof-mn3 versi IR FP32 menggunakan lingkungan Python 3.11 **terpisah** untuk Open Model Zoo. Dari folder penyimpanan model sementara, pasang openvino-dev==2024.6.0 dan dependensi yang diminta konverter model sesuai dokumentasi. Unduh dan konversi model, lalu salin anti-spoof-mn3.xml dan anti-spoof-mn3.bin dari public/anti-spoof-mn3/FP32 ke face-local/models.
   - Petunjuk model dan lisensi https://github.com/openvinotoolkit/open_model_zoo/tree/master/models/public/anti-spoof-mn3

~~~powershell
omz_downloader --name anti-spoof-mn3
omz_converter --name anti-spoof-mn3 --precisions FP32
~~~

Dari face-local, jalankan layanan:

~~~powershell
py -3.11 -m venv .venv
.\.venv\Scripts\python.exe -m pip install -r requirements.txt
$env:BPR_FACE_SECRET = 'ISI_KUNCI_ACAK_YANG_SAMA_DENGAN_BACKEND_MINIMAL_32_KARAKTER'
.\.venv\Scripts\python.exe server.py
~~~

Gunakan rahasia acak yang sama pada MONITORING_FACE_SECRET di backend/.env. Atur MONITORING_FACE_URL=http://127.0.0.1:8765 dan MONITORING_FACE_REQUIRED=true, lalu jalankan php artisan config:clear. Layanan hanya mendengarkan localhost. Ngrok tetap menuju backend Laravel. Jangan meneruskan port layanan wajah.

Pemeriksaan memakai pencocokan 1:1 SFace dengan model anti-spoof pasif berbasis foto. Ini membutuhkan pengujian tingkat penolakan dan ketahanan spoof di perangkat nyata sebelum dipakai untuk operasional. Data contoh atau relawan pilot yang disetujui dibutuhkan untuk verifikasi tersebut. Foto verifikasi diproses oleh layanan lokal dan tidak disimpan oleh sisi server aplikasi. Template pendaftaran disimpan terenkripsi. Simpan APP_KEY secara aman dan tetapkan persetujuan pemrosesan, akses admin, serta retensi bersama BPR sebelum mengumpulkan biometrik pegawai.

## Cek setelah pemasangan

- Login sebagai kepala tim. Buka Absensi dan Istirahat, unduh XLSX masing-masing, cek filter lintas tim dan isi kode manual.
- Pada HP pilot, buka kamera kegiatan dalam situasi GPS tersedia dan ditolak. Cek stempel serta metadata di detail laporan.
- Jika layanan wajah diaktifkan dan profil sudah terdaftar, uji wajah cocok, wajah lain, foto dari layar, grant kedaluwarsa, dan koreksi presensi.

Patch ini berisi kode sumber dan migrasi. APK hasil build dan model bobot wajah dihasilkan atau dipasang terpisah.

Folder docs/contoh berisi contoh XLSX dengan nama dan data fiktif. Pada pengujian lokal, kedua workbook dibuat dengan PhpSpreadsheet dan dibuka ulang. Pengujian mencakup konversi WITA, filter tim, periode lintas bulan, status manual, nilai jam Excel, serta sesi yang belum selesai. APK, inference model wajah pada perangkat nyata, dan tampilan Filament di instalasi Windows masih perlu diverifikasi.
