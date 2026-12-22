# Tiga materi tetap ADMIX

Materi 1 / Stage 1: Konsep Dasar Pelayanan Prima (20 halaman PDF asli).
Materi 2 / Stage 2: Pelayanan Prima Melalui Telepon (15 halaman).
Materi 3 / Stage 3: Pelayanan Prima Secara Tertulis (23 halaman).

## Setup awal (sekali pada database lokal)
Cadangkan database dan storage sebelum migrasi. Salin tiga PDF yang diberikan pemilik proyek ke `storage/app/material-initial/` di repositori backend. Jangan commit folder atau berkas sumber ke GitHub. Nama berkas: `Materi 1.pdf`, `Materi 2.pdf`, `Materi 3.pdf`.

```bash
docker compose exec app php artisan migrate
docker compose exec --user www-data app php artisan admix:import-fixed-materials storage/app/material-initial
docker compose restart worker
```

Jika sudah ada materi berbeda di satu Stage, command berhenti tanpa menimpa. Setelah memeriksa/cadangkan data dan memastikan file awal memang harus mengganti materi lama, ulangi dengan `--replace-existing`. ID materi dan Quiz terkait dipertahankan. Jika database mempunyai lebih dari satu materi per Stage, migrasi berhenti sebelum perubahan schema; tentukan ID kanonis bersama pemilik data dahulu, jangan menghapus sembarangan.

Command mengkonversi dan menerbitkan PDF awal secara sinkron; dapat memerlukan beberapa menit. Setelah berhasil, daftar guru dan siswa berisi tepat tiga materi. PDF asli tetap privat di storage Laravel. Format PDF/PPTX (maks 50 MB, 1–100 slide) didukung untuk revisi berikutnya.

## Revisi guru
1. Edit salah satu slot.
2. Unggah berkas baru, simpan revisi; materi aktif tidak berubah.
3. Muat ulang status hingga revisi siap.
4. Preview Revisi, lalu Terbitkan Revisi. Publish memverifikasi ID revisi yang dipreview. Jika gagal konversi, materi lama tetap aktif dan berkas revisi dapat diganti.
5. Buka kembali materi siswa untuk mengambil versi terbaru. Siswa yang masih membuka versi lama saat penerbitan mungkin perlu membuka ulang karena slide lama dipensiunkan saat publish.

Queue worker `materials` harus berjalan; pastikan image Docker memiliki LibreOffice, Poppler, cwebp. Setelah perubahan backend, jalankan pengujian `docker compose exec app php artisan test --filter=FixedMaterialRevisionTest`.
