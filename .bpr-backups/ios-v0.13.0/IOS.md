# Memasang Petugas BPR di iPhone

Target Runner adalah iOS 15.0 atau lebih baru. Siapkan Mac dengan Xcode yang kompatibel dengan Flutter 3.50, CocoaPods, dan iPhone untuk menguji kamera serta lokasi. Backend Laravel tetap memakai alamat HTTPS yang sama dengan Android. Contoh di bawah memakai URL pengganti. Isi dengan alamat backend yang benar, termasuk akhiran `/api/v1`.

## Uji di iPhone dengan kabel

1. Terapkan ZIP v0.7.0 di folder utama proyek v0.6.0. Jalankan backend dengan HTTPS yang dapat diakses dari iPhone. Cadangkan proyek sebelum menimpa berkas jika ada edit lokal.
2. Dari folder utama proyek pada Mac, jalankan:

   ```sh
   cd android
   flutter doctor -v
   flutter pub get
   dart run build_runner build
   cd ios
   pod install
   open Runner.xcworkspace
   cd ..
   ```

3. Di Xcode, pilih **Runner → Signing & Capabilities**, aktifkan **Automatically manage signing**, dan pilih Team Apple Anda. Jika Bundle Identifier sudah dipakai oleh Team lain, ubah ke ID unik yang dikelola Team Anda. Pertahankan konfigurasi Keychain untuk sesi login dan draf terenkripsi.
4. Hubungkan dan buka kunci iPhone. Setujui **Trust This Computer**. Jika diminta iOS, aktifkan **Developer Mode**.
5. Dari folder `android/`, jalankan:

   ```sh
   flutter devices
   flutter run -d ID_IPHONE --dart-define=API_BASE_URL=https://monitoring.example.com/api/v1
   ```

6. Masuk dengan akun **petugas**. Izinkan akses kamera dan lokasi saat aplikasi digunakan. Aktifkan **Lokasi Presisi** ketika GPS diminta untuk istirahat. Coba foto mulai dan selesai, laporan kegiatan, riwayat, serta ATK. Buka rekap web dan periksa kedua foto melalui **Lihat detail**.

iPhone memakai tampilan Flutter bawaan dengan navigasi Hari Ini, Kegiatan, Riwayat, dan ATK. Tampilan dashboard petugas berbeda dari antarmuka khusus Android. Kamera geotag dan format foto dipakai pada kedua platform.

## Distribusi melalui TestFlight

Daftarkan aplikasi di App Store Connect menggunakan akun Apple Developer Program dan Bundle Identifier yang sama dengan Xcode. Dari folder `android/` di Mac, buat arsip bertanda tangan:

```sh
flutter build ipa --release --dart-define=API_BASE_URL=https://monitoring.example.com/api/v1
```

Unggah arsip dari Xcode Organizer atau IPA dari `build/ios/ipa/` melalui Transporter, lalu undang penguji via TestFlight. Naikkan build number di `pubspec.yaml` setiap kali mengunggah build baru.

Panduan resmi [Flutter untuk iOS](https://docs.flutter.dev/deployment/ios).
