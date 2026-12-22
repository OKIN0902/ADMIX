# Tiga materi tetap ADMIX

Materi 1 / Stage 1: Konsep Dasar Pelayanan Prima (20 halaman PDF asli).
Materi 2 / Stage 2: Pelayanan Prima Melalui Telepon (15 halaman).
Materi 3 / Stage 3: Pelayanan Prima Secara Tertulis (23 halaman).

## Setup awal

Cadangkan database dan storage sebelum migrasi. Letakkan file pemilik proyek di storage/app/material-initial/ dengan nama Materi 1.pdf, Materi 2.pdf, dan Materi 3.pdf. Jangan commit PDF ke Git.

Migrasi memilih ID terkecil sebagai slot kanonis untuk setiap Stage. Duplikat lama tidak dihapus; baris duplikat tetap tersimpan dengan slot_stage NULL dan tidak tampil pada katalog siswa/guru. Untuk database yang sedang diperbaiki: ID 1 menjadi Stage 1, ID 2 tetap sebagai arsip, Stage 2 dan 3 dibuat dari PDF awal.

Perintah:

    docker compose exec app php artisan migrate
    docker compose exec --user www-data app php artisan admix:import-fixed-materials storage/app/material-initial --replace-existing
    docker compose restart worker

Opsi --replace-existing diperlukan karena ID 1 sudah berisi PDF lama yang berbeda. Proses impor memeriksa ketiga PDF terlebih dahulu, lalu mengganti Stage 1 melalui mekanisme revisi, dan membuat slot Stage 2 serta 3. Jangan jalankan command ini bersamaan dengan impor lain. Jika command terputus di tengah, periksa daftar materi dan jalankan ulang; materi yang sudah identik dan terbit akan dilewati.

PDF awal dikonversi dan diterbitkan oleh command impor. PDF asli disimpan privat di Laravel. Revisi berikutnya dilakukan dari Portal Guru: unggah, tunggu konversi, preview, lalu terbitkan manual.

## Revisi guru

1. Pilih salah satu dari tiga slot.
2. Unggah PDF/PPTX pengganti (maksimal 50 MB).
3. Materi aktif tetap tersedia selama konversi.
4. Preview revisi, lalu terbitkan. Backend memeriksa ID revisi yang dipreview.
5. ID slot dan relasi Quiz tidak berubah.

Queue worker materials harus berjalan; pastikan image Docker memiliki LibreOffice, Poppler, dan cwebp.
