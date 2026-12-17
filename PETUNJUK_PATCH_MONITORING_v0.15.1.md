# Patch v0.15.1 — Pengaturan Kegiatan

Dasar pemasangan **v0.15.0**. Pada versi sebelumnya, formulir admin mengirim permintaan simpan ke `POST /operasi/formulir` dan `POST /operasi/jenis`. Kedua rute itu belum terdaftar. Patch memasang kedua rute dan mengarahkan Admin kembali ke Editor Formulir setelah penyimpanan.

## Pasang pada salinan uji

1. Cadangkan folder proyek dan database.
2. Ekstrak ZIP ke akar proyek yang berisi folder `backend`. Salin file sesuai letaknya.
3. Dari akar proyek jalankan perintah berikut.

~~~sh
cd backend
php artisan migrate
php artisan optimize:clear
php artisan route:list --path=operasi/formulir
~~~

## Coba pengaturan kegiatan

1. Masuk sebagai **Admin**. Buka **Pengaturan Kegiatan → Jenis Kegiatan**.
2. Pilih **Buka editor** pada kegiatan yang akan diubah. Ubah satu label, lalu klik **Simpan draf**. Status **Draf** akan muncul pada editor. Klik **Terbitkan versi** untuk memberlakukannya bagi petugas.
3. Pilih **Hapus** pada jenis yang ingin dikeluarkan dari daftar aktif. Periksa nama dan tim pada konfirmasi, lalu klik **Hapus jenis kegiatan**.
4. Gunakan **Arsip → Pulihkan** untuk mengaktifkan kembali jenis yang telah diarsipkan.

| Kondisi jenis kegiatan | Hasil tindakan Hapus |
| --- | --- |
| Belum pernah terbit dan belum dipakai laporan atau KPI | Jenis dan drafnya dihapus permanen. |
| Pernah terbit atau terkait dengan laporan atau KPI | Jenis dipindahkan ke Arsip. Riwayat laporan, versi formulir, dan perhitungan KPI dari laporan lama tetap dapat diakses. |

Jenis yang diarsipkan keluar dari pilihan laporan baru di Android dan portal iPhone. Petugas masih bisa menyelesaikan revisi yang diminta untuk laporan terdahulu. Jika indikator KPI aktif perlu diganti sumbernya, buka **Pengaturan KPI** pada tim terkait.

## Jalankan tes di lingkungan pengembangan

~~~sh
php artisan view:cache
composer test -- --filter ActivityCatalogueTest
~~~

Tes memakai database pengujian proyek. Skenarionya meliputi simpan draf dan terbitkan versi, konflik penyimpanan antartab, pembatasan akses Admin, hapus draf, arsip, pemulihan, serta laporan dan KPI yang sudah tercatat.
