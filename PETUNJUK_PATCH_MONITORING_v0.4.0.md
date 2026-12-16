# Monitoring Petugas BPR Kotabaru v0.4.0

Dashboard web mengikuti prototipe yang Anda lampirkan. Ringkasan, Istirahat, Kegiatan, Kinerja, dan ATK memakai data dari server. Admin tetap mendapat menu administrasi dan pengaturan.

## Pasang

1. Gunakan proyek yang sudah dipasangi patch Istirahat dan ATK v0.3.0. ZIP ini juga memuat berkas antarmuka Android v0.3.1 yang dibutuhkan dan perbaikan jarak dashboard.
2. Cadangkan database, lalu ekstrak ZIP ke akar proyek E:/Kerja/monitoring-bpr. Pada hosting, perbarui juga folder backend dari patch ini.
3. Jalankan migrasi dan bersihkan cache tampilan serta rute. Migrasi menambah tabel bukti istirahat.

```powershell
Set-Location 'E:\Kerja\monitoring-bpr\backend'
php artisan migrate
php artisan route:clear
php artisan view:clear
```

4. Muat ulang dashboard dengan Ctrl+F5. Berkas desain dimuat dari folder public tanpa kompilasi aset tambahan.
5. Build dan install ulang APK. Ganti alamat ngrok apabila alamat API Anda sudah berubah.

```powershell
Set-Location 'E:\Kerja\monitoring-bpr'
.\tools\build-android.ps1 -ApiUrl 'https://tanned-amplify-enable.ngrok-free.dev/api/v1'
```

## Penggunaan

Untuk **Mulai istirahat** dan **Selesai istirahat**, ambil foto baru melalui kamera aplikasi. Tunggu GPS siap dengan akurasi maksimal 100 meter. Foto memuat waktu WITA dan koordinat yang tercetak, sedangkan waktu dan koordinat juga tersimpan bersama catatan pada server. Jika verifikasi wajah diaktifkan, aplikasi memakai kamera depan dan memverifikasi wajah dari jepretan tersebut. Jika lokasi belum tersedia atau foto terlalu lama, petugas perlu mengambil foto baru. Gunakan APK baru untuk mencatat istirahat setelah server diperbarui.

Foto dapat dilihat pada kolom **Bukti foto** di **Istirahat → Detail sesi istirahat** sesuai akses tim. Entri historis dan koreksi manual yang memang belum mempunyai bukti ditandai dengan tanda pisah.

Di Android, ketuk avatar **Profil petugas → Tampilan aplikasi → Terang atau Gelap**. Pilihan tersimpan di perangkat.

Pengujian mencakup render Blade dan transaksi bukti foto dengan SQLite, serta simulasi tema dan alur WebView. Build APK dan pengambilan foto di ponsel memerlukan Flutter SDK dan perangkat Android.
