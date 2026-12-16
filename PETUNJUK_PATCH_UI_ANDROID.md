# Patch UI Android Monitoring Petugas BPR Kotabaru v0.3.1

Patch ini memakai tampilan ponsel dari prototipe HTML yang Anda kirim. Logo, font Inter dan Manrope, ikon, warna, kartu, tab, dan panel pilihan mengikuti sumber tersebut. Layar kamera memakai aset desain yang sama dengan pratinjau dari kamera perangkat. Nama petugas, tim, jam WITA, GPS, serta hasil istirahat, laporan, kinerja, dan ATK dimuat dari aplikasi.

## Pasang

1. Pasang patch Istirahat dan ATK v0.3.0 pada proyek lebih dulu.
2. Ekstrak ZIP ke `E:\Kerja\monitoring-bpr`, yaitu folder yang memuat `android`, `backend`, dan `tools`. Setujui penggantian file yang namanya sama.
3. Build ulang APK dari PowerShell. Ganti URL contoh dengan alamat API HTTPS yang biasa dipakai.

```powershell
Set-Location 'E:\Kerja\monitoring-bpr'
.\tools\build-android.ps1 -ApiUrl 'https://ALAMAT-API-ANDA/api/v1'
```

Hasil build pilot umumnya ada di `android\build\app\outputs\flutter-apk\app-pilot-debug.apk`. Pasang APK dengan flavor dan kunci penandatanganan yang sama agar Android dapat memperbarui instalasi lama. Untuk produksi, gunakan `-Flavor produksi -Release` dengan pengaturan penandatanganan yang sudah dipakai proyek.

Semua perubahan ada di folder `android`. Backend yang sudah memasang v0.3.0 dapat langsung melayani UI ini tanpa migrasi tambahan.

## Cek di ponsel

1. Login sebagai Petugas. Buka **Hari Ini**, **Kegiatan**, **Riwayat**, **Kinerja**, dan **ATK**.
2. Coba istirahat dan koreksi, buka formulir tim, lalu pilih kamera atau lampiran. Periksa bahwa waktu WITA dan lokasi tampil ketika foto diambil dengan GPS siap.
3. Pilih barang ATK yang stoknya tersedia, isi jumlah, dan kirim. Pastikan riwayat menampilkan status dari server.

Pengujian pengemasan memeriksa kesamaan aset HTML dan menjalankan alur antarmuka dengan simulasi respons API. Build APK dan pengujian kamera di ponsel perlu dilakukan pada mesin yang memiliki Flutter dan Android SDK.

Lisensi font Inter dan Manrope disertakan dalam `android/assets/monitoring_android.html`.
