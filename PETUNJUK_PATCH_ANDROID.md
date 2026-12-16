# Patch build Android BPR Kotabaru

Untuk proyek v0.1 di mesin yang melaporkan minimum Gradle 9.3.1. Patch memakai Gradle 9.5.0, Android Gradle Plugin 9.3.1, dan Kotlin Gradle Plugin 2.4.20 sesuai versi template Flutter 3.50. Kedua opsi DSL dan Kotlin bawaan AGP diatur ke false agar sesuai dengan plugin Kotlin yang saat ini dipakai. Flavor pilot dan produksi serta pembacaan key.properties tetap tersedia.

1. Ekstrak isi ZIP ke akar proyek yang berisi backend, android, dan tools, misalnya E:/Kerja/monitoring-bpr. Izinkan penggantian empat berkas Gradle di android/android. Simpan salinan dahulu jika pernah mengubah Gradle sendiri.
2. Di PowerShell, dari akar proyek:

~~~powershell
flutter --version
Set-Location .\android
flutter clean
Set-Location ..
.\tools\build-android.ps1 -ApiUrl 'https://ALAMAT-PILOT-ANDA/api/v1'
~~~

Ganti URL contoh dengan URL HTTPS pilot yang biasa digunakan. Gradle akan mengunduh versi baru saat build pertama. Hasil yang diharapkan adalah android/build/app/outputs/flutter-apk/app-pilot-debug.apk.

Jika Java dilaporkan terlalu lama, jalankan flutter doctor -v untuk melihat JDK yang dipakai Flutter. Gradle 9 memerlukan Java 17 atau lebih baru. Jika build berhenti lagi, simpan keluaran bagian What went wrong beserta flutter --version.

Empat berkas telah dicocokkan dengan sumber v0.1 dan panduan Flutter. Build APK perlu diverifikasi pada mesin Windows dengan Flutter dan Android SDK.

Panduan Flutter https://docs.flutter.dev/release/breaking-changes/android-build-tool-minimum-versions
