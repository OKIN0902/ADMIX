# Google AI Studio untuk ADMIX

Branch ini memakai Gemini API dari Laravel untuk penilaian Stage 1 (percakapan), Stage 2 (logbook), dan Stage 3 (surat). Godot tetap hanya berkomunikasi dengan Laravel.

## Konfigurasi

1. Buat API key di Google AI Studio untuk project yang memiliki akses ke model pilihan.
2. Untuk Docker lokal, salin `.env.example` ke `.env` dan isi `GEMINI_API_KEY`. Untuk Docker produksi, salin `.env.production.example` ke `.env.production` dan isi key di sana sebelum menjalankan `docker compose --env-file .env.production -f compose.production.yaml up -d --build`. Jangan commit nilai key dan jangan kirim ke aplikasi Godot.
3. Set `GEMINI_MODEL` sesuai nama model yang tersedia di project AI Studio. Nilai contoh: `gemini-3.5-flash-lite`. Bila model berbeda, ubah variabel ini tanpa mengedit kode.
4. Opsional: sesuaikan `GEMINI_TIMEOUT` (detik, default 75). Jika konfigurasi Laravel di-cache, jalankan `php artisan config:clear` lalu `php artisan config:cache` di server.
5. Deploy branch backend dan Godot `feature/gemini-api-integration` bersamaan; Godot memvalidasi `assessment_mode = gemini_contextual` pada hasil Stage 2 dan 3.

Permintaan memakai `generateContent` dengan JSON schema. Rubrik, kasus terverifikasi, perhitungan bintang, serta penyimpanan idempotent berdasarkan `request_id` tetap di Laravel. Kegagalan AI tidak menyimpan penilaian. Kesalahan kuota HTTP 429 diteruskan kepada Godot agar pemain dapat mencoba lagi dengan request yang sama.

## Kapasitas gratis

Periksa batas RPM, TPM, dan RPD pada dashboard AI Studio untuk model dan project Anda; angka dapat berbeda menurut project/tier. Sebagai contoh jika batas efektif 15 RPM, 36 permintaan yang datang pada menit yang sama tidak semuanya dapat langsung diproses. Jika batas efektif 3 RPM, dampaknya lebih besar. Pada branch ini belum ada antrean server otomatis: permintaan yang terkena 429 meminta pemain menunggu lalu mencoba lagi. Batas harian juga dapat menghentikan penilaian hingga reset kuota. Untuk sesi 36 pemain secara serentak, gunakan kapasitas/tier yang cukup atau tambahkan antrean asinkron sebelum pemakaian produksi.

Google AI Studio API key tidak disertakan dalam repo. Penilaian live membutuhkan key aktif, model tersedia, dan kuota pada project Anda.
