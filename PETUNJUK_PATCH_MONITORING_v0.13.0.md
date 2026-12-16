# Patch Monitoring BPR v0.13.0 · Rekap Istirahat

## Pemasangan

1. Ekstrak ZIP ke folder utama Monitoring BPR **v0.12.0** yang berisi `backend/` dan `android/`.
2. Dari folder `backend/`, jalankan `php artisan optimize:clear`. Untuk instalasi berbasis container, deploy kembali backend dengan berkas patch ini, termasuk `resources/templates/rekap-istirahat.xlsx`.
3. Dari folder utama proyek, jalankan perintah ini di PowerShell untuk menonaktifkan target build iPhone.

   ```powershell
   .\tools\disable-ios-build.ps1
   ```

   Skrip memindahkan `android/ios` dan `docs/IOS.md` jika tersedia ke `.bpr-backups/ios-v0.13.0/`. Cadangan tersebut dapat dipindahkan kembali ke lokasi awal bila diperlukan.

## Rekap web dan Excel

Buka **Istirahat** di web. Periode awal mencakup tujuh hari kalender terakhir dalam WITA. Pilih periode, tim, petugas, atau status sesi. Opsi **Senin–Jumat** tersedia saat pemilih periode dibuka.

**Lihat sesi** membuka seluruh sesi untuk petugas, tim, dan tanggal pada baris tersebut. Pada sesi yang memiliki bukti, **Lihat Foto** membuka foto mulai dan selesai yang tersedia. Klik foto untuk membuka ukuran asli.

**Unduh Excel** memakai seluruh hasil filter. Sheet **Rekap Harian** berisi satu baris per tanggal, petugas, dan tim. Sheet **Detail Sesi** berisi satu baris per sesi, dengan jam dan durasi sebagai nilai waktu Excel. Durasi selesai hanya menghitung sesi yang telah ditutup. Tampilan dan tata letaknya mengikuti template Excel yang disertakan.

## APK Android

Rekap web dan Excel berlaku setelah backend diterapkan. Jika membangun APK **0.13.0**, jalankan skrip Android seperti biasa dengan URL API yang digunakan proyek.

```powershell
.\tools\build-android.ps1 -ApiUrl 'https://monitoring.example.com/api/v1'
```
