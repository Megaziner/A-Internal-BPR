# Monitoring Petugas BPR Kotabaru v0.6.0

Patch ini untuk proyek yang sudah memakai v0.5.0 ATK Administrator dan Rekap Excel.

## Isi perubahan

- KPI, target, definisi indikator, realisasi manual, dan ekspor Kinerja dihapus dari web, Android, dan API. Ringkasan operasional tetap menampilkan jumlah laporan dan sesi istirahat.
- Kode ekspor masuk/pulang dan catatan absensi lama dibersihkan. Laporan kegiatan, akun dan tim, foto serta koreksi istirahat, dan rekap ATK tetap tersedia.
- Migrasi menghapus tabel `targets`, `actuals`, `definitions`, `indicators`, `exports`, dan `attendance_day_notes`, serta kolom `sessions_work.work_seconds`. Migrasi membersihkan kunci percobaan ulang realisasi dan antrean ekspor Kinerja lama. Tabel sesi dan peristiwa bersama tetap menyimpan riwayat yang sudah tercatat.
- Pada pemasangan APK baru, migrasi lokal membersihkan antrean realisasi KPI dan bagian KPI dari cache beranda. Draf laporan, bukti, dan pengajuan ATK yang masih menunggu sinkronisasi tetap disimpan.

## Pemasangan

1. Cadangkan database dan folder proyek sebelum migrasi. Ekspor SQL dari phpMyAdmin dapat dipakai sebagai cadangan. **Migrasi menghapus data lama yang tercantum di atas secara permanen. Pemulihan data perlu memakai cadangan.**
2. Hentikan proses Laravel dan queue worker versi sebelumnya selama pembaruan, jika keduanya sedang berjalan.
3. Ekstrak ZIP ke akar proyek `E:\Kerja\monitoring-bpr` dan timpa berkas yang namanya sama. Jika server backend terpisah, terapkan perubahan backend dan pembersihan berkas lama pada server itu juga.
4. Jalankan dari PowerShell.

```powershell
Set-Location 'E:\Kerja\monitoring-bpr'
.\tools\bersihkan-kode-lama.ps1
Set-Location .\backend
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan migrate
```

5. Jalankan kembali backend, lalu buka Ringkasan dan muat ulang dashboard. Di menu Istirahat dan ATK, uji unduhan Excel.
6. Jalankan ulang Android melalui USB dengan API HTTPS yang berlaku. Jika endpoint ngrok berubah, gunakan alamat baru dan pertahankan akhiran `/api/v1`.

```powershell
Set-Location 'E:\Kerja\monitoring-bpr\android'
flutter run --debug --flavor pilot '--dart-define=API_BASE_URL=https://tanned-amplify-enable.ngrok-free.dev/api/v1'
```

Untuk membuat APK yang dapat dipasang terpisah, jalankan `tools/build-android.ps1` dari akar proyek dengan `-ApiUrl` yang sama.
