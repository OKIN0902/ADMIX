<?php

// Adapted from ADMIX_20_Ilustrasi_Kasus_dan_Bukti.pdf. Phones are fictional training values; uncertain causes stay unknown.
return [[
'case_code' => 'ADMIX-01',
'category' => 'Produk',
'title' => 'Kekurangan jumlah pesanan',
'customer_name' => 'Rina Pratiwi',
'age' => 29,
'organization' => 'PT Citra Mandiri',
'phone_number' => '0800-0000-0001',
'order_code' => 'ORD-085',
'reference_label' => 'nomor pesanan',
'product' => '10 rim kertas A4',
'order_date' => '14 Desember 2026',
'delivery_estimate' => 'Sebelum pukul 12.00',
'simulation_date' => '14 Desember 2026',
'complaint' => 'Saya memesan 10 rim kertas A4, tetapi baru menerima 7 rim pagi ini.',
'shipping_status' => 'Nota lunas Rp550.000 untuk 10 rim; foto menunjukkan 7 rim diterima; tidak ada pemberitahuan pengiriman sebagian.',
'cause' => 'Selisih 3 rim; penyebab operasional belum diketahui.',
'expectation' => 'Pengiriman 3 rim tanpa biaya tambahan',
'tone' => 'Kecewa, tegas, kooperatif',
'follow_up' => 'Verifikasi nota dan jumlah bersama gudang; koordinasikan pengiriman kekurangan atau eskalasi pemenuhan.',
'initial_message' => 'Selamat pagi. Saya memesan 10 rim kertas A4, tetapi baru menerima 7 rim pagi ini.',
'evidence' => [[
'title' => 'Foto barang yang diterima',
'path' => 'res://art/case_evidence/ADMIX-01/bukti_1.png'
], [
'title' => 'Nota pembelian',
'path' => 'res://art/case_evidence/ADMIX-01/bukti_2.png'
]]
], [
'case_code' => 'ADMIX-02',
'category' => 'Produk',
'title' => 'Kesalahan jenis barang',
'customer_name' => 'Andini Putri',
'age' => 27,
'organization' => 'PT Prima Sejahtera',
'phone_number' => '0800-0000-0002',
'order_code' => 'ORD-086',
'reference_label' => 'nomor pesanan',
'product' => '5 kotak pulpen tinta hitam',
'order_date' => '14 Desember 2026',
'delivery_estimate' => 'Besok pagi',
'simulation_date' => '14 Desember 2026',
'complaint' => 'Saya memesan lima kotak pulpen hitam, tetapi semuanya berisi pulpen merah.',
'shipping_status' => 'Nota lunas Rp240.000 mencantumkan 5 kotak tinta hitam; foto menunjukkan lima kotak tinta merah.',
'cause' => 'Warna barang tidak sesuai nota; penyebab salah kirim belum diketahui.',
'expectation' => 'Penukaran tanpa biaya tambahan sebelum kegiatan',
'tone' => 'Kecewa namun ramah',
'follow_up' => 'Verifikasi foto dan nota; koordinasi penukaran atau alternatif pemenuhan dengan gudang.',
'initial_message' => 'Selamat pagi. Saya memesan lima kotak pulpen hitam, tetapi semuanya berisi pulpen merah.',
'evidence' => [[
'title' => 'Foto lima kotak pulpen merah',
'path' => 'res://art/case_evidence/ADMIX-02/bukti_1.png'
], [
'title' => 'Nota pemesanan',
'path' => 'res://art/case_evidence/ADMIX-02/bukti_2.png'
]]
], [
'case_code' => 'ADMIX-03',
'category' => 'Produk',
'title' => 'Kerusakan fisik barang baru',
'customer_name' => 'Budi Santoso',
'age' => 35,
'organization' => 'Usaha percetakan',
'phone_number' => '0800-0000-0003',
'order_code' => 'ORD-087',
'reference_label' => 'nomor pesanan',
'product' => 'Printer meja P-120',
'order_date' => '14 Desember 2026',
'delivery_estimate' => 'Esok hari',
'simulation_date' => '14 Desember 2026',
'complaint' => 'Printer baru saya retak di bagian depan kanan dan tidak menyala saat dicoba.',
'shipping_status' => 'Nota lunas Rp1.850.000 untuk 1 printer baru; foto retakan dan laporan tidak menyala; belum digunakan selain percobaan.',
'cause' => 'Kerusakan fisik dan fungsi; penyebab kerusakan belum terverifikasi.',
'expectation' => 'Penggantian unit berfungsi',
'tone' => 'Tegas, khawatir',
'follow_up' => 'Verifikasi kerusakan dan nota; koordinasi inspeksi, retur atau penggantian sesuai prosedur.',
'initial_message' => 'Selamat pagi. Printer baru saya retak di bagian depan kanan dan tidak menyala saat dicoba.',
'evidence' => [[
'title' => 'Foto retakan pada printer',
'path' => 'res://art/case_evidence/ADMIX-03/bukti_1.png'
], [
'title' => 'Nota pembelian',
'path' => 'res://art/case_evidence/ADMIX-03/bukti_2.png'
]]
], [
'case_code' => 'ADMIX-04',
'category' => 'Pengiriman',
'title' => 'Keterlambatan pengiriman',
'customer_name' => 'Siti Ramadhani',
'age' => 31,
'organization' => 'PT Sentosa Abadi',
'phone_number' => '0800-0000-0004',
'order_code' => 'ORD-088',
'reference_label' => 'nomor pesanan',
'product' => '30 buku agenda',
'order_date' => '12 Desember 2026',
'delivery_estimate' => '14 Desember 2026 sebelum 10.00',
'simulation_date' => '14 Desember 2026 pukul 15.00',
'complaint' => 'Buku agenda dijanjikan tiba sebelum pukul 10.00, tetapi hingga pukul 15.00 belum sampai.',
'shipping_status' => 'Konfirmasi jadwal 14 Desember sebelum 10.00; pelacakan TRK-088 pukul 15.00 masih di pusat sortir, estimasi terbaru belum tersedia; tidak ada pemberitahuan.',
'cause' => 'Keterlambatan terverifikasi; alasan pusat sortir belum diketahui.',
'expectation' => 'Lokasi dan estimasi kedatangan yang dapat diandalkan',
'tone' => 'Cemas, kecewa',
'follow_up' => 'Koordinasi dengan ekspedisi untuk memverifikasi lokasi paket dan estimasi terbaru; eskalasi keterlambatan untuk pemenuhan pesanan buku agenda.',
'initial_message' => 'Selamat pagi. Buku agenda dijanjikan tiba sebelum pukul 10.00, tetapi hingga pukul 15.00 belum sampai.',
'evidence' => [[
'title' => 'Konfirmasi pengiriman',
'path' => 'res://art/case_evidence/ADMIX-04/bukti_1.png'
], [
'title' => 'Pelacakan paket',
'path' => 'res://art/case_evidence/ADMIX-04/bukti_2.png'
]]
], [
'case_code' => 'ADMIX-05',
'category' => 'Transaksi',
'title' => 'Ketidaksesuaian harga tagihan',
'customer_name' => 'Dimas Pratama',
'age' => 28,
'organization' => 'PT Karya Nusantara',
'phone_number' => '0800-0000-0005',
'order_code' => 'ORD-089',
'reference_label' => 'nomor pesanan',
'product' => '10 map arsip',
'order_date' => '14 Desember 2026',
'delivery_estimate' => 'Tidak tercantum',
'simulation_date' => '14 Desember 2026',
'complaint' => 'Harga yang disetujui Rp25.000 per map, tetapi saya sudah membayar Rp30.000 per map untuk 10 unit.',
'shipping_status' => 'QUO-089 11 Desember total Rp250.000 disetujui; nota ORD-089 lunas Rp300.000; selisih Rp50.000.',
'cause' => 'Ketidaksesuaian penawaran dan tagihan; penyebab belum diketahui.',
'expectation' => 'Penjelasan, koreksi dan pengembalian selisih bila terbukti keliru',
'tone' => 'Kritis, teliti, profesional',
'follow_up' => 'Verifikasi penawaran dan nota dengan keuangan; ajukan koreksi serta pengembalian selisih sesuai persetujuan.',
'initial_message' => 'Selamat pagi. Harga yang disetujui Rp25.000 per map, tetapi saya sudah membayar Rp30.000 per map untuk 10 unit.',
'evidence' => [[
'title' => 'Penawaran harga',
'path' => 'res://art/case_evidence/ADMIX-05/bukti_1.png'
], [
'title' => 'Nota pembayaran',
'path' => 'res://art/case_evidence/ADMIX-05/bukti_2.png'
]]
], [
'case_code' => 'ADMIX-06',
'category' => 'Transaksi',
'title' => 'Pembayaran terdebit dua kali',
'customer_name' => 'Nabila Azzahra',
'age' => 25,
'organization' => 'CV Maju Bersama',
'phone_number' => '0800-0000-0006',
'order_code' => 'ORD-090',
'reference_label' => 'nomor pesanan',
'product' => 'Pesanan Rp450.000',
'order_date' => '14 Desember 2026',
'delivery_estimate' => 'Tidak tercantum',
'simulation_date' => '14 Desember 2026',
'complaint' => 'Pembayaran pertama pukul 08.51 terlihat gagal; saya ulang pukul 08.56, tetapi rekening terdebit dua kali.',
'shipping_status' => 'TRX-901 dan TRX-902 masing-masing Rp450.000 berhasil, total debit Rp900.000; pesanan ORD-090 tercatat dibayar satu kali dengan TRX-902.',
'cause' => 'Dua debit untuk satu pesanan; penyebab teknis belum terverifikasi.',
'expectation' => 'Pengembalian Rp450.000 dan kepastian pesanan diproses',
'tone' => 'Cemas, terbuka untuk verifikasi',
'follow_up' => 'Rekonsiliasi transaksi dengan keuangan/payment provider; ajukan pengembalian satu debit yang terverifikasi.',
'initial_message' => 'Selamat pagi. Pembayaran pertama pukul 08.51 terlihat gagal; saya ulang pukul 08.56, tetapi rekening terdebit dua kali.',
'evidence' => [[
'title' => 'Mutasi pembayaran',
'path' => 'res://art/case_evidence/ADMIX-06/bukti_1.png'
], [
'title' => 'Konfirmasi transaksi pesanan',
'path' => 'res://art/case_evidence/ADMIX-06/bukti_2.png'
]]
], [
'case_code' => 'ADMIX-07',
'category' => 'Pelayanan',
'title' => 'Respons petugas kurang profesional',
'customer_name' => 'Ratna Wulandari',
'age' => 38,
'organization' => 'Pelanggan',
'phone_number' => '0800-0000-0007',
'order_code' => 'ORD-091',
'reference_label' => 'nomor pesanan',
'product' => '2 kursi kantor ergonomis model K-210',
'order_date' => '14 Desember 2026 pukul 09.00',
'delivery_estimate' => '18 Desember 2026',
'simulation_date' => '14 Desember 2026',
'complaint' => 'Saya memesan dua kursi kantor untuk ruang layanan. Saat menanyakan spesifikasi dan status pesanan, petugas chat menyuruh saya membaca katalog sendiri lalu menutup sesi padahal saya masih membutuhkan informasi.',
'shipping_status' => 'ORD-091 tercatat untuk 2 kursi kantor ergonomis model K-210; riwayat CHAT-091 menunjukkan pertanyaan pelanggan pukul 09.12, balasan meremehkan pukul 09.13, lalu sesi ditutup pukul 09.14 saat pelanggan masih membutuhkan informasi.',
'cause' => 'Layanan purnajual tidak menjawab pertanyaan pelanggan mengenai pesanan; alasan petugas belum diketahui.',
'expectation' => 'Permohonan maaf, penjelasan spesifikasi, dan informasi status pesanan',
'tone' => 'Kecewa, sensitif terhadap nada, tidak kasar',
'follow_up' => 'Tinjau riwayat CHAT-091, berikan informasi spesifikasi dan status ORD-091; eskalasi kualitas pelayanan ke supervisor.',
'initial_message' => 'Selamat pagi. Saya memesan dua kursi kantor untuk ruang layanan. Saat menanyakan spesifikasi dan status pesanan, petugas chat menyuruh saya membaca katalog sendiri lalu menutup sesi padahal saya masih membutuhkan informasi.',
'evidence' => [[
'title' => 'Riwayat obrolan layanan',
'path' => 'res://art/case_evidence/ADMIX-07/bukti_1.png'
]]
], [
'case_code' => 'ADMIX-08',
'category' => 'Informasi & promosi',
'title' => 'Bonus promosi tidak disertakan',
'customer_name' => 'Fajar Nugroho',
'age' => 30,
'organization' => 'Usaha kecil',
'phone_number' => '0800-0000-0008',
'order_code' => 'ORD-092',
'reference_label' => 'nomor pesanan',
'product' => 'Mesin laminasi L-200',
'order_date' => '12 Desember 2026',
'delivery_estimate' => 'Belum tersedia',
'promotion_period' => '10–15 Desember 2026',
'simulation_date' => '14 Desember 2026',
'complaint' => 'Saya membeli mesin laminasi Rp750.000 saat promo, tetapi bonus 100 lembar plastik tidak ikut dikirim.',
'shipping_status' => 'PROMO-LAM100 berlaku 10–15 Desember; transaksi lunas 12 Desember memenuhi tanggal promo; daftar kiriman tidak mencantumkan bonus.',
'cause' => 'Bonus tidak tercantum dalam kiriman; penyebab belum diketahui.',
'expectation' => 'Pemenuhan bonus sesuai promosi',
'tone' => 'Kecewa, mempertanyakan konsistensi',
'follow_up' => 'Verifikasi syarat promo dan transaksi; koordinasi pemenuhan bonus atau eskalasi ke tim promosi.',
'initial_message' => 'Selamat pagi. Saya membeli mesin laminasi Rp750.000 saat promo, tetapi bonus 100 lembar plastik tidak ikut dikirim.',
'evidence' => [[
'title' => 'Poster promosi Desember',
'path' => 'res://art/case_evidence/ADMIX-08/bukti_1.png'
], [
'title' => 'Daftar barang kiriman',
'path' => 'res://art/case_evidence/ADMIX-08/bukti_2.png'
]]
], [
'case_code' => 'ADMIX-09',
'category' => 'Purnajual',
'title' => 'Pengembalian dana melewati tenggat',
'customer_name' => 'Lestari Ayuningtyas',
'age' => 29,
'organization' => 'CV Cipta Mandiri',
'phone_number' => '0800-0000-0009',
'order_code' => 'ORD-093',
'reference_label' => 'nomor pesanan',
'product' => 'Pengembalian dana Rp600.000',
'order_date' => '1 Desember 2026',
'delivery_estimate' => '4 Desember 2026',
'simulation_date' => '10 Desember 2026',
'complaint' => 'Pesanan dibatalkan 1 Desember karena stok tidak tersedia. Refund dijanjikan 4 Desember, tetapi hingga 10 Desember belum diterima.',
'shipping_status' => 'REF-093 disetujui Rp600.000 paling lambat 4 Desember; mutasi sampai 10 Desember tidak menunjukkan kredit yang cocok.',
'cause' => 'Tenggat refund terlewati; status proses keuangan belum diketahui.',
'expectation' => 'Status refund dan jadwal penyelesaian jelas',
'tone' => 'Tidak sabar karena janji terlewati',
'follow_up' => 'Telusuri status REF-093 dengan keuangan; eskalasi keterlambatan dan komunikasikan jadwal terverifikasi.',
'initial_message' => 'Selamat pagi. Pesanan dibatalkan 1 Desember karena stok tidak tersedia. Refund dijanjikan 4 Desember, tetapi hingga 10 Desember belum diterima.',
'evidence' => [[
'title' => 'Persetujuan pengembalian dana',
'path' => 'res://art/case_evidence/ADMIX-09/bukti_1.png'
], [
'title' => 'Riwayat mutasi terkait',
'path' => 'res://art/case_evidence/ADMIX-09/bukti_2.png'
]]
], [
'case_code' => 'ADMIX-10',
'category' => 'Layanan teknis',
'title' => 'Teknisi tidak hadir sesuai jadwal',
'customer_name' => 'Arif Rahman',
'age' => 34,
'organization' => 'PT Bintang Persada',
'phone_number' => '0800-0000-0010',
'order_code' => 'ORD-094',
'reference_label' => 'nomor pesanan',
'product' => 'Layanan kunjungan teknisi untuk pemeriksaan mesin fotokopi',
'order_date' => '14 Desember 2026',
'delivery_estimate' => 'Kunjungan teknisi 15 Desember 2026 pukul 10.00',
'simulation_date' => '15 Desember 2026 pukul 14.00',
'complaint' => 'Teknisi dijadwalkan pukul 10.00, tetapi sampai pukul 14.00 belum datang dan tidak menghubungi kami.',
'shipping_status' => 'ORD-094 adalah pesanan layanan kunjungan teknisi untuk pemeriksaan mesin fotokopi; jadwal pukul 10.00 telah dikonfirmasi, tetapi portal pukul 14.00 belum mencatat kedatangan atau perubahan jadwal.',
'cause' => 'Kunjungan belum terlaksana; alasan ketidakhadiran belum diketahui.',
'expectation' => 'Jadwal baru atau teknisi pengganti',
'tone' => 'Frustrasi karena pekerjaan terhambat',
'follow_up' => 'Hubungi penjadwalan teknisi untuk konfirmasi; koordinasi teknisi pengganti atau eskalasi prioritas.',
'initial_message' => 'Selamat pagi. Saya memesan layanan kunjungan teknisi untuk mesin fotokopi. Teknisi dijadwalkan pukul 10.00, tetapi sampai pukul 14.00 belum datang dan tidak menghubungi kami.',
'evidence' => [[
'title' => 'Konfirmasi janji teknisi',
'path' => 'res://art/case_evidence/ADMIX-10/bukti_1.png'
], [
'title' => 'Portal status kunjungan',
'path' => 'res://art/case_evidence/ADMIX-10/bukti_2.png'
]]
], [
'case_code' => 'ADMIX-11',
'category' => 'Administrasi',
'title' => 'Kesalahan identitas dalam faktur',
'customer_name' => 'Maya Kartika',
'age' => 32,
'organization' => 'PT Sinar Utama',
'phone_number' => '0800-0000-0011',
'order_code' => 'ORD-095',
'reference_label' => 'nomor pesanan',
'product' => 'Pesanan perlengkapan kantor senilai Rp2.350.000',
'order_date' => '14 Desember 2026',
'delivery_estimate' => 'Laporan besok',
'simulation_date' => '14 Desember 2026',
'complaint' => 'Faktur untuk pesanan perlengkapan kantor saya mencantumkan PT Sinar Jaya, padahal identitas pembeli yang saya kirim adalah PT Sinar Utama.',
'shipping_status' => 'ORD-095 tercatat atas nama PT Sinar Utama, kontak Maya Kartika, total Rp2.350.000; faktur INV-095 justru mencantumkan PT Sinar Jaya dengan nominal sama dan status lunas.',
'cause' => 'Nama perusahaan pada faktur salah; penyebab input belum diketahui.',
'expectation' => 'Faktur pengganti dengan identitas benar tanpa perubahan nominal',
'tone' => 'Teliti, tegas',
'follow_up' => 'Verifikasi data penagihan dengan administrasi; ajukan faktur koreksi atau eskalasi ke keuangan.',
'initial_message' => 'Selamat pagi. Faktur untuk pesanan perlengkapan kantor saya mencantumkan PT Sinar Jaya, padahal identitas pembeli yang saya kirim adalah PT Sinar Utama.',
'evidence' => [[
'title' => 'Konfirmasi data penagihan',
'path' => 'res://art/case_evidence/ADMIX-11/bukti_1.png'
], [
'title' => 'Faktur pembelian',
'path' => 'res://art/case_evidence/ADMIX-11/bukti_2.png'
]]
], [
'case_code' => 'ADMIX-12',
'category' => 'Transaksi',
'title' => 'Pesanan terlanjur dikirim setelah pembatalan',
'customer_name' => 'Kevin Aditya',
'age' => 26,
'organization' => 'CV Garuda Karya',
'phone_number' => '0800-0000-0012',
'order_code' => 'ORD-096',
'reference_label' => 'nomor pesanan',
'product' => '2 rak dokumen Rp480.000',
'order_date' => '11 Desember 2026',
'delivery_estimate' => 'Tidak tercantum',
'simulation_date' => '12 Desember 2026',
'complaint' => 'Pembatalan sudah dikonfirmasi pukul 09.00 tanggal 11 Desember, tetapi paket dikirim sore itu dan tiba besoknya masih tersegel.',
'shipping_status' => 'Konfirmasi pembatalan 11 Desember 09.00; TRK-096 diserahkan ke ekspedisi 16.00; diterima 12 Desember 10.25.',
'cause' => 'Pengiriman terjadi setelah pembatalan; penyebab belum terverifikasi.',
'expectation' => 'Petunjuk retur dan penyelesaian transaksi tanpa biaya akibat pengiriman tersebut',
'tone' => 'Bingung, kooperatif',
'follow_up' => 'Verifikasi pembatalan dan pelacakan; koordinasi retur/penjemputan atau eskalasi biaya dan transaksi.',
'initial_message' => 'Selamat pagi. Pembatalan sudah dikonfirmasi pukul 09.00 tanggal 11 Desember, tetapi paket dikirim sore itu dan tiba besoknya masih tersegel.',
'evidence' => [[
'title' => 'Konfirmasi pembatalan',
'path' => 'res://art/case_evidence/ADMIX-12/bukti_1.png'
], [
'title' => 'Pelacakan kiriman',
'path' => 'res://art/case_evidence/ADMIX-12/bukti_2.png'
]]
], [
'case_code' => 'ADMIX-13',
'category' => 'Pengiriman',
'title' => 'Paket dikirim ke lokasi yang keliru',
'customer_name' => 'Dewi Anggraini',
'age' => 33,
'organization' => 'PT Cemerlang Bersama',
'phone_number' => '0800-0000-0013',
'order_code' => 'ORD-097',
'reference_label' => 'nomor pesanan',
'product' => 'Perlengkapan kantor',
'order_date' => '14 Desember 2026',
'delivery_estimate' => 'Gedung B lantai 2',
'simulation_date' => '14 Desember 2026',
'complaint' => 'Paket seharusnya ke Gedung B lantai 2, tetapi tercatat diserahkan ke keamanan Gedung D. Di lokasi tujuan tidak ada paket.',
'shipping_status' => 'Alamat ORD-097 Gedung B lantai 2, serahkan ke staf administrasi; TRK-097 pukul 11.24 menunjukkan Gedung D pos keamanan.',
'cause' => 'Lokasi serah terima berbeda dengan tujuan; penyebab belum diketahui.',
'expectation' => 'Paket ditemukan dan dikirim ke lokasi benar',
'tone' => 'Khawatir, tidak menuduh',
'follow_up' => 'Telusuri bukti serah terima bersama kurir dan keamanan; koordinasi pengambilan dan penyerahan ulang.',
'initial_message' => 'Selamat pagi. Paket seharusnya ke Gedung B lantai 2, tetapi tercatat diserahkan ke keamanan Gedung D. Di lokasi tujuan tidak ada paket.',
'evidence' => [[
'title' => 'Alamat pesanan',
'path' => 'res://art/case_evidence/ADMIX-13/bukti_1.png'
], [
'title' => 'Bukti serah terima',
'path' => 'res://art/case_evidence/ADMIX-13/bukti_2.png'
]]
], [
'case_code' => 'ADMIX-14',
'category' => 'Purnajual',
'title' => 'Penolakan klaim garansi',
'customer_name' => 'Hendra Saputra',
'age' => 40,
'organization' => 'Biro jasa dokumen',
'phone_number' => '0800-0000-0014',
'order_code' => 'ORD-098',
'reference_label' => 'nomor pesanan',
'product' => 'Scanner S-310',
'order_date' => '10 Juni 2026',
'delivery_estimate' => 'Garansi 12 bulan sejak pembelian',
'simulation_date' => '14 Desember 2026',
'complaint' => 'Scanner bermasalah 14 Desember; klaim ditolak karena dianggap garansi enam bulan, padahal kartu menyebut dua belas bulan.',
'shipping_status' => 'ORD-098 untuk scanner S-310 seri SIM-S310-098, dibeli 10 Juni; kartu garansi GAR-098 menyebut masa garansi 12 bulan dan tunduk pemeriksaan unit; klaim CLM-098 ditolak dengan alasan enam bulan.',
'cause' => 'Alasan penolakan tidak sesuai durasi kartu; kelayakan kerusakan masih perlu diperiksa.',
'expectation' => 'Pemeriksaan ulang dan prosedur klaim yang benar',
'tone' => 'Kritis, berbasis bukti',
'follow_up' => 'Verifikasi kartu dan penolakan dengan purnajual; ajukan review klaim dan pemeriksaan unit.',
'initial_message' => 'Selamat pagi. Scanner yang saya beli melalui pesanan saya bermasalah pada 14 Desember. Klaim ditolak karena dianggap bergaransi enam bulan, padahal kartu garansi menyebut dua belas bulan.',
'evidence' => [[
'title' => 'Kartu garansi produk',
'path' => 'res://art/case_evidence/ADMIX-14/bukti_1.png'
], [
'title' => 'Pesan penolakan klaim',
'path' => 'res://art/case_evidence/ADMIX-14/bukti_2.png'
]]
], [
'case_code' => 'ADMIX-15',
'category' => 'Pelayanan',
'title' => 'Keluhan berulang tanpa kesinambungan',
'customer_name' => 'Vina Maharani',
'age' => 25,
'organization' => 'CV Langkah Maju',
'phone_number' => '0800-0000-0015',
'order_code' => 'ORD-099',
'reference_label' => 'nomor pesanan',
'product' => 'Langganan layanan akun pemesanan bisnis selama satu tahun',
'order_date' => '13 Desember 2026',
'delivery_estimate' => 'Akses aktif selama satu tahun setelah verifikasi',
'simulation_date' => '14 Desember 2026',
'complaint' => 'Akun layanan pemesanan bisnis yang saya beli melalui pesanan saya dinonaktifkan. Tiga petugas dalam dua hari meminta saya mengulang data tanpa menjelaskan tindak lanjut.',
'shipping_status' => 'ORD-099 mencatat pembelian langganan layanan akun pemesanan bisnis satu tahun; riwayat TIK-099A pada 13 Desember pukul 08.40, TIK-099B pukul 15.05, dan TIK-099C pada 14 Desember pukul 09.10 menunjukkan pelanggan diminta mengulang data tanpa penyelesaian tercatat.',
'cause' => 'Riwayat penanganan tidak berkesinambungan; alasan akun dinonaktifkan belum diketahui.',
'expectation' => 'Status jelas, kesinambungan dan pemulihan akses setelah verifikasi',
'tone' => 'Lelah, minta riwayat ditinjau',
'follow_up' => 'Gabungkan riwayat tiket dan tetapkan penanggung jawab; eskalasi verifikasi akses ke tim teknis.',
'initial_message' => 'Selamat pagi. Akun layanan pemesanan bisnis yang saya beli melalui pesanan saya dinonaktifkan. Tiga petugas dalam dua hari meminta saya mengulang data tanpa menjelaskan tindak lanjut.',
'evidence' => [[
'title' => 'Riwayat tiket bantuan',
'path' => 'res://art/case_evidence/ADMIX-15/bukti_1.png'
], [
'title' => 'Cuplikan percakapan',
'path' => 'res://art/case_evidence/ADMIX-15/bukti_2.png'
]]
], [
'case_code' => 'ADMIX-16',
'category' => 'Layanan teknis',
'title' => 'Pekerjaan instalasi tidak selesai',
'customer_name' => 'Rudi Hartono',
'age' => 36,
'organization' => 'Kantor Rudi Hartono',
'phone_number' => '0800-0000-0016',
'order_code' => 'ORD-100',
'reference_label' => 'nomor pesanan',
'product' => 'Layanan instalasi scanner jaringan pada 4 komputer',
'order_date' => '14 Desember 2026',
'delivery_estimate' => 'Konfigurasi 4 komputer',
'simulation_date' => '14 Desember 2026',
'complaint' => 'Setelah teknisi pulang, hanya satu dari empat komputer bisa memakai scanner jaringan.',
'shipping_status' => 'ORD-100 adalah pesanan layanan instalasi scanner jaringan pada 4 komputer senilai Rp400.000 dan telah lunas; uji pukul 14.35 menunjukkan komputer 01 terhubung, sedangkan komputer 02–04 tidak terdeteksi.',
'cause' => 'Tiga komputer belum terhubung; penyebab teknis belum diketahui.',
'expectation' => 'Penyelesaian instalasi sesuai cakupan',
'tone' => 'Tenang, tegas',
'follow_up' => 'Tinjau cakupan dan hasil uji; koordinasi kunjungan lanjutan atau dukungan teknis jarak jauh yang sesuai.',
'initial_message' => 'Selamat pagi. Saya memesan layanan instalasi scanner jaringan untuk empat komputer. Setelah teknisi pulang, hanya satu komputer yang bisa memakai scanner jaringan.',
'evidence' => [[
'title' => 'Surat perintah pekerjaan',
'path' => 'res://art/case_evidence/ADMIX-16/bukti_1.png'
], [
'title' => 'Uji koneksi setelah instalasi',
'path' => 'res://art/case_evidence/ADMIX-16/bukti_2.png'
]]
], [
'case_code' => 'ADMIX-17',
'category' => 'Informasi & promosi',
'title' => 'Informasi ketersediaan stok tidak akurat',
'customer_name' => 'Citra Paramitha',
'age' => 28,
'organization' => 'Toko alat tulis',
'phone_number' => '0800-0000-0017',
'order_code' => 'ORD-101',
'reference_label' => 'nomor pesanan',
'product' => '8 kotak tinta printer yang dipesan untuk diambil di gerai',
'order_date' => '14 Desember 2026',
'delivery_estimate' => '14 Desember pukul 13.00',
'simulation_date' => '14 Desember 2026',
'complaint' => 'Stok delapan kotak tinta dijanjikan disisihkan untuk pukul 13.00, tetapi saat saya tiba barang tidak ada.',
'shipping_status' => 'ORD-101 dengan referensi reservasi gerai RSV-101 dikonfirmasi pukul 09.15 bahwa 8 kotak tinta disisihkan; pemberitahuan gerai pukul 13.10 menyatakan stok 0 dan reservasi tidak ditemukan.',
'cause' => 'Konfirmasi stok tidak sesuai kondisi gerai; penyebab belum diketahui.',
'expectation' => 'Penjelasan jujur dan opsi pemenuhan tanpa perjalanan sia-sia',
'tone' => 'Kecewa, menghargai kejujuran',
'follow_up' => 'Verifikasi reservasi dengan gerai dan gudang; tawarkan pemenuhan alternatif setelah memastikan stok.',
'initial_message' => 'Selamat pagi. Saya memesan delapan kotak tinta printer dan mendapat konfirmasi bahwa barang disisihkan untuk pukul 13.00, tetapi saat saya tiba barang tidak tersedia.',
'evidence' => [[
'title' => 'Konfirmasi reservasi',
'path' => 'res://art/case_evidence/ADMIX-17/bukti_1.png'
], [
'title' => 'Pemberitahuan pengambilan',
'path' => 'res://art/case_evidence/ADMIX-17/bukti_2.png'
]]
], [
'case_code' => 'ADMIX-18',
'category' => 'Layanan digital',
'title' => 'Sistem pemesanan tidak dapat digunakan',
'customer_name' => 'Bagas Firmansyah',
'age' => 24,
'organization' => 'Lembaga kursus',
'phone_number' => '0800-0000-0018',
'order_code' => 'ORD-102',
'reference_label' => 'nomor pesanan',
'product' => '12 stapler standar',
'order_date' => '14 Desember 2026 pukul 09.20',
'delivery_estimate' => 'Dalam dua hari kerja setelah pembayaran terverifikasi',
'simulation_date' => '14 Desember 2026',
'complaint' => 'Saya menyelesaikan checkout untuk 12 stapler pukul 09.20. Saldo rekening sudah terdebit, tetapi status pesanan masih menunggu pembayaran dan pesanan belum diproses.',
'shipping_status' => 'ORD-102 tercatat untuk 12 stapler @Rp32.000 dengan subtotal Rp384.000; sistem pembayaran masih berstatus pending, sedangkan bukti mutasi menunjukkan debit Rp384.000; rekonsiliasi transaksi belum selesai.',
'cause' => 'Status pembayaran pada sistem berbeda dengan mutasi rekening; penyebab rekonsiliasi belum diketahui.',
'expectation' => 'Verifikasi pembayaran dan pemrosesan pesanan tanpa tagihan ganda',
'tone' => 'Bingung, ingin petunjuk jelas',
'follow_up' => 'Rekonsiliasi pembayaran ORD-102 dengan tim digital dan penyedia pembayaran; pastikan pesanan diproses atau eskalasi pengembalian jika debit ganda terverifikasi.',
'initial_message' => 'Selamat pagi. Saya menyelesaikan checkout untuk 12 stapler pukul 09.20. Saldo rekening sudah terdebit, tetapi status pesanan masih menunggu pembayaran dan pesanan belum diproses.',
'evidence' => [[
'title' => 'Rincian pesanan ORD-102',
'path' => 'res://art/case_evidence/ADMIX-18/bukti_1.png'
], [
'title' => 'Status pembayaran pada situs',
'path' => 'res://art/case_evidence/ADMIX-18/bukti_2.png'
]]
], [
'case_code' => 'ADMIX-19',
'category' => 'Pelayanan',
'title' => 'Nomor antrean terlewati',
'customer_name' => 'Rahayu Puspitasari',
'age' => 42,
'organization' => 'Koperasi',
'phone_number' => '0800-0000-0019',
'order_code' => 'ORD-103',
'reference_label' => 'nomor pesanan',
'product' => 'Pesanan layanan administrasi koperasi dengan nomor antrean',
'order_date' => '14 Desember 2026 pukul 10.05',
'delivery_estimate' => 'Pelayanan sesuai urutan antrean atau prioritas yang sah',
'simulation_date' => '14 Desember 2026',
'complaint' => 'Saya memesan layanan administrasi koperasi dan menerima nomor antrean A-017 pukul 10.05, tetapi A-018 dan A-019 dipanggil tanpa A-017 muncul.',
'shipping_status' => 'ORD-103 tercatat untuk layanan administrasi koperasi dengan tiket antrean A-017 pukul 10.05; riwayat panggilan 10.14 A-015, 10.20 A-018, 10.25 A-018, dan 10.31 A-019; A-017 tidak tercantum.',
'cause' => 'Nomor antrean tidak muncul; alasan prioritas atau gangguan belum diketahui.',
'expectation' => 'Penjelasan dan pelayanan sesuai urutan atau prioritas yang dapat dipertanggungjawabkan',
'tone' => 'Kecewa, tetap sopan',
'follow_up' => 'Verifikasi tiket dan log antrean dengan loket; koordinasi pemulihan urutan atau eskalasi bila perlu.',
'initial_message' => 'Selamat pagi. Saya memesan layanan administrasi koperasi dan menerima nomor antrean A-017 pukul 10.05, tetapi A-018 dan A-019 dipanggil tanpa A-017 muncul.',
'evidence' => [[
'title' => 'Tiket antrean',
'path' => 'res://art/case_evidence/ADMIX-19/bukti_1.png'
], [
'title' => 'Riwayat panggilan antrean',
'path' => 'res://art/case_evidence/ADMIX-19/bukti_2.png'
]]
], [
'case_code' => 'ADMIX-20',
'category' => 'Produk',
'title' => 'Kualitas hasil cetak tidak sesuai',
'customer_name' => 'Bayu Prakoso',
'age' => 32,
'organization' => 'Layanan cetak dokumen',
'phone_number' => '0800-0000-0020',
'order_code' => 'ORD-104',
'reference_label' => 'nomor pesanan',
'product' => 'Kartrid tinta hitam KT-51',
'order_date' => '14 Desember 2026',
'delivery_estimate' => 'Tidak tercantum',
'simulation_date' => '14 Desember 2026',
'complaint' => 'Kartrid hitam baru yang kompatibel menghasilkan garis putus-putus dan cetakan pucat meski dipasang sesuai petunjuk dan dibersihkan sekali.',
'shipping_status' => 'Nota ORD-104 satu KT-51 kompatibel printer P-51, Rp185.000 lunas; halaman uji 10.50 menunjukkan garis putus-putus dan hitam rendah; kartrid lama lebih baik menurut pelanggan.',
'cause' => 'Kualitas hasil cetak tidak sesuai; penyebab kartrid belum terbukti.',
'expectation' => 'Pemeriksaan kualitas dan penggantian jika terbukti bermasalah',
'tone' => 'Kritis, bersedia mengikuti pemeriksaan',
'follow_up' => 'Verifikasi nota, kompatibilitas dan hasil uji; koordinasi pemeriksaan kualitas atau penggantian bersyarat.',
'initial_message' => 'Selamat pagi. Kartrid hitam baru yang kompatibel menghasilkan garis putus-putus dan cetakan pucat meski dipasang sesuai petunjuk dan dibersihkan sekali.',
'evidence' => [[
'title' => 'Nota pembelian',
'path' => 'res://art/case_evidence/ADMIX-20/bukti_1.png'
], [
'title' => 'Hasil halaman uji cetak',
'path' => 'res://art/case_evidence/ADMIX-20/bukti_2.png'
]]
]];
