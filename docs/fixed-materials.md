# Materi dan latihan independen ADMIX

Tiga slot tetap: Materi 1 — Konsep Dasar Pelayanan Prima, Materi 2 — Pelayanan Prima Melalui Telepon, Materi 3 — Pelayanan Prima Secara Tertulis. `slot_number` tidak terkait Stage permainan. Kolom `stage` lama hanya untuk kompatibilitas riwayat, bukan aturan akses.

## Setup database lokal (sekali)
Cadangkan database DAN storage sebelum migrasi. Salin tiga PDF pemilik proyek ke `storage/app/material-initial/` (jangan commit PDF). Nama berkas: `Materi 1.pdf`, `Materi 2.pdf`, `Materi 3.pdf`.

Pada database lama yang sudah diperiksa, ID 1 menjadi slot materi pertama; ID 2 (PPTX uji) tetap tersimpan dengan nomor slot NULL. Migrasi penyiapan mempertahankan ID tertua per nomor legacy, tidak menghapus duplikat, dan migrasi berikutnya menjadikan nomor slot independen. Pastikan pemetaan ini sesuai database yang digunakan.

```bash
docker compose exec app php artisan migrate
docker compose exec --user www-data app php artisan admix:import-fixed-materials storage/app/material-initial --teacher=23 --replace-existing
docker compose restart worker
```

Gunakan ID akun guru yang benar. `--replace-existing` menyetujui penggantian materi aktif setelah konversi sukses; lakukan hanya setelah backup. Impor awal otomatis menerbitkan tiga PDF secara sinkron, bukan revisi guru biasa. Bila gagal, periksa status sebelum mencoba lagi. Materi lama tetap aktif selama konversi revisi. PDF/PPTX sumber privat; gambar slide materi terbit bisa dibaca tanpa login. Berkas lama dari slot aktif dipensiunkan setelah terbit.

## Guru
1. Edit salah satu dari tiga slot, unggah PDF/PPTX (maks. 50 MB).
2. Tunggu konversi, muat ulang dan buka Preview Revisi.
3. Tekan Terbitkan Revisi; ID materi dan kaitan latihan tetap.
4. Tambah quiz: pilih materi terkait, durasi, soal, kunci jawaban; terbitkan. Quiz lama tanpa materi tidak muncul pada latihan tamu; hubungkan jika memang sesuai.
5. Halaman riwayat quiz hanya menampilkan riwayat akun lama, bukan latihan tamu.

## Tamu
Buka Materi 1, 2 atau 3 tanpa login. Setiap slide yang berhasil muncul diakui secara berurutan oleh server; tombol Coba Latihan Quiz hanya aktif setelah semua slide dan bila quiz telah diterbitkan. Quiz yang tersedia hanya milik materi itu. Skor diperiksa server, sementara dan tidak terkait akun maupun Stage. Pembukaan ulang selalu membuat token baru mulai dari nol. Token lama kedaluwarsa; revisi materi membatalkan token lama. Server memverifikasi urutan tampilan, bukan menyatakan seseorang benar-benar membaca isi. Fallback slide lokal tidak dapat membuka latihan server.

Queue worker `materials` memerlukan LibreOffice, Poppler, cwebp. Sesi tamu menggunakan cache Laravel dengan atomic lock (database, Redis, atau file pada satu server); gunakan cache bersama untuk lebih dari satu instance.

## Pengujian
```bash
docker compose exec app php artisan test --filter='GuestLearningTest|FixedMaterialRevisionTest|MaterialManagementTest|QuizManagementTest'
```
