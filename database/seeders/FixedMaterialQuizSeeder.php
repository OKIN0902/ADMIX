<?php

namespace Database\\Seeders;

use App\\Models\\LearningMaterial;
use App\\Models\\Quiz;
use Illuminate\\Database\\Seeder;
use Illuminate\\Support\\Facades\\DB;
use RuntimeException;

class FixedMaterialQuizSeeder extends Seeder
{
    public function run(): void
    {
        $question = static fn (string $text, array $options, int $correct, string $explanation): array => [
            'question' => $text,
            'options' => $options,
            'correct_index' => $correct,
            'explanation' => $explanation,
        ];

        $catalog = [
            1 => [
                'title' => 'Kuis Materi 1 - Konsep Dasar Pelayanan Prima',
                'description' => '20 soal pilihan ganda tentang konsep pelayanan prima, pelanggan, SOP, konsep 6A, penanganan komplain, pemilihan solusi, dan evaluasi.',
                'questions' => [
                    $question("Apa yang dimaksud dengan pelayanan prima?", [
                        "Upaya memberikan layanan terbaik sesuai kebutuhan pelanggan dan standar yang berlaku",
                        "Pelayanan yang hanya mengutamakan kecepatan tanpa memeriksa kebutuhan pelanggan",
                        "Pelayanan yang memberikan semua permintaan pelanggan tanpa mempertimbangkan aturan",
                        "Kegiatan menawarkan produk sebanyak mungkin kepada setiap pelanggan",
                    ], 0, "Pelayanan prima adalah upaya memberikan layanan terbaik sesuai kebutuhan pelanggan dan standar yang berlaku."),
                    $question("Manfaat pelayanan prima bagi pelanggan adalah ...", [
                        "Petugas dapat mengurangi jumlah laporan tanpa menindaklanjutinya",
                        "Kebutuhan terpenuhi, informasi jelas, serta hak dan keluhan ditangani secara adil",
                        "Perusahaan dapat membatasi informasi tentang produk",
                        "Pelanggan harus menyelesaikan sendiri setiap masalah yang terjadi",
                    ], 1, "Bagi pelanggan, pelayanan prima membantu memenuhi kebutuhan, memberikan informasi yang jelas, dan menangani hak serta keluhan secara adil."),
                    $question("Mengapa pelayanan prima bermanfaat bagi perusahaan?", [
                        "Agar perusahaan tidak perlu menerima masukan pelanggan",
                        "Agar petugas dapat mengabaikan standar layanan",
                        "Untuk menjaga kepercayaan dan hubungan pelanggan serta meningkatkan kualitas layanan melalui masukan",
                        "Untuk memindahkan seluruh tanggung jawab kepada pelanggan",
                    ], 2, "Pelayanan prima menjaga kepercayaan dan hubungan pelanggan serta menjadi sumber masukan untuk meningkatkan kualitas layanan."),
                    $question("Contoh pelanggan eksternal adalah ...", [
                        "Bagian gudang yang menerima data pesanan dari bagian penjualan",
                        "Rekan kerja yang menerima hasil pekerjaan bagian administrasi",
                        "Petugas kasir yang menerima laporan dari petugas layanan",
                        "Pembeli dari luar organisasi yang menggunakan produk atau jasa",
                    ], 3, "Pelanggan eksternal berasal dari luar organisasi dan membeli atau menggunakan produk maupun jasa."),
                    $question("Contoh pelanggan internal adalah ...", [
                        "Tim gudang yang menerima data pesanan dari bagian penjualan",
                        "Pembeli yang datang membeli buku di toko",
                        "Pengunjung yang menggunakan jasa perusahaan",
                        "Pelanggan yang mengirim keluhan melalui email",
                    ], 0, "Pelanggan internal merupakan pihak di dalam organisasi yang menerima hasil kerja bagian lain."),
                    $question("Apa fungsi utama Standar Operasional Prosedur (SOP) dalam pelayanan?", [
                        "Menggantikan kebutuhan petugas untuk berkomunikasi dengan pelanggan",
                        "Menjadi pedoman langkah kerja petugas dalam melayani pelanggan",
                        "Memberikan kebebasan kepada petugas untuk mengubah semua ketentuan",
                        "Menentukan bahwa setiap keluhan harus ditolak",
                    ], 1, "SOP menjadi pedoman bagi petugas agar pelayanan dilakukan melalui langkah dan ketentuan yang jelas."),
                    $question("Manakah yang termasuk unsur standar pelayanan dalam SOP?", [
                        "Warna seragam, jumlah meja, dan dekorasi ruang",
                        "Jumlah pengikut media sosial perusahaan",
                        "Prosedur dan syarat, waktu respons, serta batas kewenangan",
                        "Target penjualan pribadi pelanggan",
                    ], 2, "Materi menjelaskan tiga unsur SOP, yaitu prosedur dan syarat, waktu respons, serta batas kewenangan petugas."),
                    $question("Petugas menemukan permintaan pelanggan berada di luar kewenangannya. Tindakan yang tepat adalah ...", [
                        "Langsung menyetujui permintaan agar pelanggan tidak kecewa",
                        "Menolak tanpa memberikan penjelasan",
                        "Mengubah ketentuan perusahaan secara sepihak",
                        "Meminta persetujuan atasan atau meneruskan kasus sesuai prosedur",
                    ], 3, "Batas kewenangan dalam SOP menentukan keputusan yang boleh diambil petugas dan kapan persetujuan atasan diperlukan."),
                    $question("Dalam konsep 6A, kemampuan (ability) berarti ...", [
                        "Penguasaan pengetahuan dan keterampilan untuk memberikan pelayanan dengan baik",
                        "Kepedulian untuk mendengarkan kebutuhan pelanggan",
                        "Kesediaan bertanggung jawab atas pelayanan",
                        "Tampilan fisik dan bahasa tubuh petugas",
                    ], 0, "Ability adalah kemampuan petugas menguasai pengetahuan dan keterampilan pelayanan."),
                    $question("Petugas mendengarkan keluhan dengan fokus, mengulang inti pembicaraan, dan mencatat kebutuhan pelanggan. Hal ini menunjukkan ...", [
                        "Appearance",
                        "Attention",
                        "Action",
                        "Accountability",
                    ], 1, "Attention merupakan perhatian dan kepedulian petugas untuk memahami kebutuhan pelanggan, termasuk mendengarkan dan mencatat informasi."),
                    $question("Petugas tetap ramah, sabar, dan menggunakan kata 'mohon maaf' saat menghadapi pelanggan yang marah. Aspek 6A yang ditunjukkan adalah ...", [
                        "Ability",
                        "Action",
                        "Attitude",
                        "Appearance",
                    ], 2, "Attitude berkaitan dengan perilaku, kesopanan, keramahan, dan profesionalisme saat melayani pelanggan."),
                    $question("Petugas segera memproses permintaan pelanggan atau mengarahkannya dengan jelas ke bagian terkait. Tindakan tersebut termasuk ...", [
                        "Attention",
                        "Appearance",
                        "Accountability",
                        "Action",
                    ], 3, "Action adalah langkah nyata petugas dalam memberikan pelayanan, termasuk memproses permintaan atau mengarahkan pelanggan."),
                    $question("Petugas mengenakan pakaian bersih dan rapi serta menjaga postur tubuh profesional. Hal ini merupakan contoh ...", [
                        "Appearance",
                        "Ability",
                        "Attention",
                        "Accountability",
                    ], 0, "Appearance berkaitan dengan tampilan fisik dan bahasa tubuh yang mencerminkan kerapian serta kesiapan melayani."),
                    $question("Petugas mengakui kesalahan, menyampaikan kepastian tindak lanjut, dan memastikan keluhan selesai. Aspek yang paling tepat adalah ...", [
                        "Attitude",
                        "Accountability",
                        "Appearance",
                        "Attention",
                    ], 1, "Accountability merupakan kesediaan bertanggung jawab atas pelayanan, keputusan, dan tindak lanjut."),
                    $question("Urutan empat tahap umum penanganan komplain dalam Materi 1 adalah ...", [
                        "Menutup laporan, meminta pembayaran, mengirim produk, lalu mengarsipkan",
                        "Membandingkan solusi, mengabaikan bukti, meminta maaf, lalu menolak",
                        "Memahami masalah, membandingkan solusi, melaksanakan solusi, lalu mengevaluasi hasil",
                        "Menentukan sanksi, menyalahkan petugas, menutup komunikasi, lalu menunggu",
                    ], 2, "Alur penanganan komplain terdiri atas memahami masalah, membandingkan solusi, melaksanakan solusi, dan mengevaluasi hasil."),
                    $question("Pelanggan berkata, 'Paket saya sudah sampai, tetapi isinya kurang satu buku.' Pertanyaan terbuka yang paling tepat adalah ...", [
                        "Apakah Anda sudah membaca syarat layanan?",
                        "Apakah Anda ingin membatalkan semua pesanan?",
                        "Benar paketnya sudah sampai, ya atau tidak?",
                        "Boleh diceritakan apa yang terjadi saat membuka paket?",
                    ], 3, "Pertanyaan terbuka memberi kesempatan pelanggan menjelaskan kronologi dan membantu petugas menggali inti keluhan."),
                    $question("Pelanggan memesan tiga buku dan baru menerima dua. Kalimat konfirmasi jumlah yang tepat adalah ...", [
                        "Jadi, dari tiga buku yang dipesan, hanya dua yang sampai, betul?",
                        "Mengapa Anda tidak memeriksa paket sejak awal?",
                        "Apakah Anda ingin membeli buku lain?",
                        "Kami akan langsung mengembalikan seluruh pembayaran.",
                    ], 0, "Konfirmasi jumlah mengulang informasi penting untuk memastikan pemahaman petugas dan pelanggan sama."),
                    $question("Bukti yang paling relevan untuk memeriksa keluhan jumlah barang kurang adalah ...", [
                        "Foto profil pelanggan dan kartu nama petugas",
                        "Nota pembelian dan foto isi paket yang diterima",
                        "Daftar promosi produk lain dan jadwal kerja petugas",
                        "Komentar pelanggan di media sosial yang tidak terkait transaksi",
                    ], 1, "Nota digunakan untuk mencocokkan jumlah pesanan, sedangkan foto membantu memeriksa jumlah barang yang diterima."),
                    $question("Pelanggan masih membutuhkan satu buku yang kurang. Buku tersedia dan pengiriman diperkirakan dua hari. Pilihan yang paling sesuai untuk ditawarkan adalah ...", [
                        "Menolak keluhan karena sebagian besar barang sudah diterima",
                        "Mengembalikan seluruh uang tanpa menanyakan kebutuhan pelanggan",
                        "Menawarkan pengiriman buku yang kurang dan menjelaskan estimasi serta risikonya",
                        "Meminta pelanggan membeli ulang tanpa memeriksa transaksi",
                    ], 2, "Pengiriman kekurangan memenuhi kebutuhan pelanggan. Estimasi harus dijelaskan sebagai perkiraan dan pelanggan perlu menyetujuinya."),
                    $question("Setelah buku yang kurang dikirim, langkah evaluasi yang tepat adalah ...", [
                        "Menghapus catatan agar laporan tidak terlihat",
                        "Menganggap masalah selesai tanpa memeriksa hasil",
                        "Meminta pelanggan membuat pesanan baru",
                        "Mencocokkan bukti pengiriman, mengonfirmasi barang telah diterima, dan memperbaiki proses bila masih ada kekurangan",
                    ], 3, "Evaluasi dilakukan dengan memeriksa catatan, mengonfirmasi hasil kepada pelanggan, dan memperbaiki proses bila masalah berulang."),
                ],
            ],
            2 => [
                'title' => 'Kuis Materi 2 - Pelayanan Prima Melalui Telepon',
                'description' => '20 soal pilihan ganda tentang komunikasi telepon, probing, penggalian keluhan, pencatatan, keamanan data, hold, transfer, eskalasi, dan penutupan panggilan.',
                'questions' => [
                    $question("Apa fungsi utama telepon dalam pelayanan pelanggan?", [
                        "Memungkinkan petugas dan pelanggan berkomunikasi suara secara langsung dari jarak jauh",
                        "Menggantikan seluruh kebutuhan pencatatan kasus",
                        "Memastikan petugas dapat melihat kondisi fisik barang pelanggan",
                        "Membuat pelanggan tidak perlu menjelaskan masalah",
                    ], 0, "Telepon memungkinkan komunikasi suara dua arah secara langsung meskipun petugas dan pelanggan berada di tempat berbeda."),
                    $question("Salah satu kekurangan pelayanan melalui telepon adalah ...", [
                        "Petugas tidak dapat menyampaikan empati melalui suara",
                        "Petugas tidak dapat melihat produk atau bukti secara langsung sehingga informasi mudah terlewat jika tidak dicatat",
                        "Pelanggan tidak dapat menjawab pertanyaan petugas",
                        "Komunikasi selalu berlangsung satu arah",
                    ], 1, "Telepon tidak menyediakan bukti visual secara langsung; karena itu informasi penting perlu digali dan dicatat."),
                    $question("Cara menjaga volume dan artikulasi saat menelepon adalah ...", [
                        "Berbicara secepat mungkin agar panggilan singkat",
                        "Berbicara dengan suara sangat pelan",
                        "Berbicara jelas, cukup terdengar, tidak bergumam, dan mengucapkan angka perlahan",
                        "Menggunakan istilah teknis tanpa penjelasan",
                    ], 2, "Volume dan artikulasi yang jelas membantu pelanggan memahami informasi, terutama angka dan data pesanan."),
                    $question("Sikap yang tepat saat pelanggan menyampaikan keluhan dengan nada tinggi adalah ...", [
                        "Menaikkan volume suara untuk mengimbangi pelanggan",
                        "Menyela agar pelanggan segera mengikuti penjelasan",
                        "Mengatakan bahwa keluhan pelanggan berlebihan",
                        "Menggunakan nada tenang, ramah, wajar, dan tidak meremehkan keluhan",
                    ], 3, "Intonasi tenang dan empatik membantu menjaga kenyamanan serta menghindari kesan menyangkal atau meremehkan pelanggan."),
                    $question("Mengapa kecepatan berbicara perlu disesuaikan dengan pelanggan?", [
                        "Agar pelanggan dapat mengikuti penjelasan dan memiliki jeda untuk bertanya",
                        "Agar petugas dapat menyelesaikan panggilan tanpa mendengarkan",
                        "Agar seluruh informasi disampaikan dalam satu tarikan napas",
                        "Agar pelanggan tidak sempat meminta klarifikasi",
                    ], 0, "Kecepatan bicara yang sesuai dan jeda membantu pelanggan memahami informasi serta mengajukan pertanyaan."),
                    $question("Perilaku yang menunjukkan fokus saat menerima panggilan adalah ...", [
                        "Makan sambil mencatat keluhan",
                        "Tidak melakukan kegiatan lain yang mengganggu dan memberi perhatian pada percakapan",
                        "Berbicara dengan rekan kerja ketika pelanggan menjelaskan",
                        "Membiarkan pelanggan mengulang informasi berkali-kali",
                    ], 1, "Petugas perlu fokus dan menghindari kegiatan lain seperti makan atau berbicara dengan orang lain selama panggilan."),
                    $question("Pelanggan melaporkan barang rusak. Informasi atau bukti kunci yang perlu diperiksa adalah ...", [
                        "Warna seragam petugas dan jadwal istirahat",
                        "Jumlah pengikut akun media sosial",
                        "Kondisi barang, foto kerusakan, dan informasi garansi",
                        "Daftar produk yang tidak dibeli pelanggan",
                    ], 2, "Untuk keluhan barang rusak, bukti kunci mencakup kondisi barang, foto, dan garansi."),
                    $question("Dalam tahapan penanganan keluhan melalui telepon, kegiatan menggali fakta, bukti, kebutuhan, lalu mengonfirmasi inti masalah termasuk tahap ...", [
                        "Evaluasi",
                        "Membandingkan",
                        "Menerapkan",
                        "Gali dan catat",
                    ], 3, "Tahap gali dan catat digunakan untuk memperoleh fakta, bukti, kebutuhan, dan konfirmasi inti masalah."),
                    $question("Pembukaan panggilan yang profesional sebaiknya memuat ...", [
                        "Salam, identitas layanan atau petugas, permohonan maaf bila relevan, dan pertanyaan tentang kendala pelanggan",
                        "Pernyataan bahwa perusahaan tidak bertanggung jawab",
                        "Permintaan pelanggan langsung menyebutkan solusi yang diinginkan",
                        "Larangan pelanggan menyampaikan kronologi",
                    ], 0, "Pembukaan yang baik menggunakan bahasa santun, memperkenalkan layanan dan petugas, lalu mempersilakan pelanggan menyampaikan kendala."),
                    $question("Manakah contoh pertanyaan terbuka dalam teknik probing?", [
                        "Apakah paket diterima hari Senin?",
                        "Bisa diceritakan kendala apa yang terjadi sejak pesanan diterima?",
                        "Apakah nomor pesanan Anda PS-218?",
                        "Apakah Anda setuju, ya atau tidak?",
                    ], 1, "Pertanyaan terbuka mendorong pelanggan menceritakan kronologi atau kendala dengan kata-katanya sendiri."),
                    $question("Manakah contoh pertanyaan tertutup?", [
                        "Apa yang terjadi ketika paket dibuka?",
                        "Bagian mana yang menurut Anda bermasalah?",
                        "Apakah barang diterima pada hari Senin pukul 10.00 WIB?",
                        "Bagaimana harapan Anda terhadap penyelesaian masalah ini?",
                    ], 2, "Pertanyaan tertutup meminta konfirmasi spesifik, biasanya dengan jawaban singkat seperti ya atau tidak."),
                    $question("Pertanyaan klarifikasi yang tepat untuk keluhan barang rusak adalah ...", [
                        "Mengapa Anda tidak menjaga barang itu?",
                        "Apakah Anda ingin mengajukan keluhan lain?",
                        "Bisakah Anda mengabaikan kerusakan tersebut?",
                        "Mohon informasinya, bagian mana dari paket yang mengalami kerusakan?",
                    ], 3, "Pertanyaan klarifikasi memperjelas bagian atau detail masalah yang belum diketahui."),
                    $question("Contoh pertanyaan untuk menggali kebutuhan pelanggan adalah ...", [
                        "Apakah Anda membutuhkan penggantian sebelum tanggal tertentu?",
                        "Siapa yang harus disalahkan atas masalah ini?",
                        "Mengapa Anda menghubungi kami sekarang?",
                        "Apakah Anda mengetahui seluruh kebijakan perusahaan?",
                    ], 0, "Pertanyaan kebutuhan membantu petugas mengetahui hasil atau waktu yang penting bagi pelanggan."),
                    $question("Setelah pelanggan menjelaskan masalah, cara memastikan pemahaman petugas adalah ...", [
                        "Langsung menawarkan produk lain",
                        "Merangkum inti pembicaraan dan meminta pelanggan mengonfirmasi kebenarannya",
                        "Mengakhiri panggilan tanpa mengulang informasi",
                        "Meminta pelanggan mengirim ulang semua informasi tanpa alasan",
                    ], 1, "Konfirmasi ringkasan membantu mencegah kesalahpahaman sebelum petugas memeriksa bukti atau memilih solusi."),
                    $question("Catatan identitas kasus dan isi keluhan sebaiknya memuat ...", [
                        "PIN, OTP, dan kata sandi pelanggan",
                        "Pendapat pribadi petugas tentang karakter pelanggan",
                        "Tanggal dan jam, identitas yang diperlukan, kontak, referensi, produk, kronologi, dampak, dan bukti",
                        "Informasi pribadi yang tidak berkaitan dengan penanganan",
                    ], 2, "Catatan panggilan memuat identitas yang diperlukan serta informasi masalah, bukti, dan hasil pemeriksaan yang relevan."),
                    $question("Informasi yang tidak boleh diminta petugas dari pelanggan adalah ...", [
                        "Nomor referensi kasus",
                        "Tanggal transaksi",
                        "Foto produk yang rusak",
                        "PIN, OTP, atau kata sandi",
                    ], 3, "Keamanan data mengharuskan petugas membatasi data yang diminta dan tidak meminta PIN, OTP, atau kata sandi."),
                    $question("Petugas perlu memeriksa informasi dan ingin menahan panggilan. Langkah yang tepat adalah ...", [
                        "Meminta izin, menjelaskan alasan dan perkiraan waktu, lalu menawarkan panggilan kembali jika terlalu lama",
                        "Menahan panggilan tanpa memberi tahu pelanggan",
                        "Mematikan telepon dan meminta pelanggan menelepon lagi",
                        "Membiarkan panggilan tersambung tanpa penjelasan",
                    ], 0, "Saat melakukan hold, petugas perlu meminta izin, menjelaskan alasan serta perkiraan waktu, dan menawarkan panggilan kembali bila perlu."),
                    $question("Saat mengalihkan panggilan ke unit lain, petugas sebaiknya ...", [
                        "Memutus panggilan tanpa penjelasan",
                        "Menjelaskan unit tujuan dan memastikan petugas penerima memahami kasus agar pelanggan tidak perlu mengulang semuanya",
                        "Meminta pelanggan mencari sendiri nomor unit terkait",
                        "Mengalihkan panggilan ke unit yang tidak berhubungan",
                    ], 1, "Transfer yang baik menjelaskan tujuan dan menjaga kesinambungan informasi agar pelanggan tidak mengulang kronologi."),
                    $question("Keluhan memerlukan keputusan di luar kewenangan petugas. Tindakan yang tepat adalah ...", [
                        "Menjanjikan hasil yang belum disetujui",
                        "Menolak laporan karena sulit ditangani",
                        "Membuat tiket atau eskalasi, menjelaskan tanggung jawab, dan menyampaikan waktu pembaruan yang realistis",
                        "Meminta pelanggan menghubungi atasan secara pribadi",
                    ], 2, "Eskalasi diperlukan untuk masalah di luar kewenangan, disertai tanggung jawab dan informasi waktu pembaruan."),
                    $question("Penutupan panggilan yang baik mencakup ...", [
                        "Mengakhiri telepon segera setelah solusi disebutkan",
                        "Mengulang seluruh keluhan tanpa menyebut kesepakatan",
                        "Meminta pelanggan menghubungi kembali tanpa nomor laporan",
                        "Merangkum kesepakatan, menjelaskan tindak lanjut, mengonfirmasi kebutuhan tambahan, dan mengucapkan salam",
                    ], 3, "Penutupan perlu merangkum kesepakatan, memberi informasi tindak lanjut, memastikan pelanggan tidak memiliki pertanyaan, dan menutup dengan sopan."),
                ],
            ],
            3 => [
                'title' => 'Kuis Materi 3 - Pelayanan Prima Secara Tertulis',
                'description' => '20 soal pilihan ganda tentang korespondensi, analisis komplain tertulis, struktur dan bagian surat, bentuk surat, penyusunan balasan, serta pemeriksaan sebelum pengiriman.',
                'questions' => [
                    $question("Apa yang dimaksud dengan korespondensi dalam pelayanan prima?", [
                        "Komunikasi tertulis melalui surat atau media elektronik untuk menyampaikan informasi layanan secara profesional",
                        "Percakapan lisan yang dilakukan petugas di ruang tunggu",
                        "Pencatatan stok barang tanpa menyampaikan informasi kepada pelanggan",
                        "Kegiatan mengirim promosi tanpa menanggapi kebutuhan pelanggan",
                    ], 0, "Korespondensi adalah komunikasi tertulis melalui surat atau media elektronik untuk menyampaikan informasi layanan secara profesional."),
                    $question("Kapan surat resmi paling tepat digunakan?", [
                        "Untuk percakapan singkat yang tidak memerlukan dokumentasi",
                        "Untuk tanggapan formal yang memerlukan identitas, perihal, dan dokumentasi resmi",
                        "Untuk menggantikan seluruh komunikasi lisan sehari-hari",
                        "Untuk mengirim pesan tanpa identitas pengirim",
                    ], 1, "Surat resmi digunakan untuk tanggapan formal yang memerlukan identitas, perihal, dan dokumentasi."),
                    $question("Hal yang perlu diperhatikan saat mengirim email pelayanan adalah ...", [
                        "Mengosongkan subjek agar penerima menebak isi pesan",
                        "Menggunakan bahasa tidak baku agar lebih singkat",
                        "Menulis subjek yang jelas serta menyertakan informasi dan lampiran yang relevan",
                        "Mengirim semua data pelanggan tanpa memeriksa penerima",
                    ], 2, "Email digunakan untuk menyampaikan informasi, tanggapan, dan lampiran dengan subjek yang jelas."),
                    $question("Penggunaan chat layanan paling tepat untuk ...", [
                        "Mengirim dokumen resmi yang memerlukan seluruh unsur surat formal",
                        "Menyampaikan keputusan internal rahasia kepada pihak umum",
                        "Menggantikan seluruh proses pemeriksaan bukti",
                        "Klarifikasi singkat dan pembaruan status melalui kanal resmi secara cepat dan responsif",
                    ], 3, "Chat layanan cocok untuk klarifikasi singkat dan pembaruan status melalui kanal resmi."),
                    $question("Salah satu tujuan surat balasan komplain adalah ...", [
                        "Mengakui pesan pelanggan dan menyampaikan inti masalah secara akurat",
                        "Membuktikan bahwa pelanggan selalu melakukan kesalahan",
                        "Menghindari pemberian informasi hasil pemeriksaan",
                        "Menutup komunikasi tanpa menjelaskan tindak lanjut",
                    ], 0, "Surat balasan bertujuan menjawab keluhan dengan mengakui pesan pelanggan dan menyampaikan inti masalah secara akurat."),
                    $question("Informasi yang perlu dicatat sebelum menyusun balasan komplain adalah ...", [
                        "Hobi pelanggan dan pendapat pribadi petugas",
                        "Identitas yang diperlukan, nomor dan tanggal pesanan, produk, jenis keluhan, dampak, serta permintaan pelanggan",
                        "Daftar seluruh produk yang tidak berkaitan dengan keluhan",
                        "Data pribadi yang tidak diperlukan untuk pemeriksaan",
                    ], 1, "Analisis awal mencatat identitas relevan, data pesanan, produk, keluhan, dampak, dan permintaan pelanggan."),
                    $question("Apa tujuan mencocokkan invoice, foto, catatan pembayaran, dan status pengiriman sebelum membalas?", [
                        "Agar petugas dapat mengubah kronologi pelanggan",
                        "Agar surat terlihat lebih panjang",
                        "Memastikan fakta dan hasil pemeriksaan benar sebelum disampaikan",
                        "Agar petugas tidak perlu menjelaskan hasil pemeriksaan",
                    ], 2, "Pemeriksaan fakta dilakukan dengan mencocokkan bukti dan data transaksi agar balasan objektif dan akurat."),
                    $question("Jika informasi dalam komplain belum lengkap, petugas sebaiknya ...", [
                        "Mengarang informasi yang belum tersedia",
                        "Menolak keluhan tanpa penjelasan",
                        "Mengirim jawaban umum tanpa meminta data yang dibutuhkan",
                        "Meminta klarifikasi secara spesifik, menjelaskan alasan kebutuhan data, dan menyebutkan kapan status diperbarui",
                    ], 3, "Jika data belum lengkap, petugas meminta klarifikasi spesifik, menjelaskan kegunaannya, dan menyampaikan waktu pembaruan."),
                    $question("Urutan struktur isi surat balasan komplain yang tepat adalah ...", [
                        "Pembuka, penjelasan, solusi, dan penutup",
                        "Penutup, solusi, pembuka, dan lampiran",
                        "Alamat tujuan, tanda tangan, perihal, dan pembuka",
                        "Solusi, salam penutup, kop surat, dan penjelasan",
                    ], 0, "Isi surat balasan komplain disusun melalui pembuka, penjelasan, solusi, dan penutup."),
                    $question("Informasi yang umumnya terdapat pada kepala surat atau kop surat adalah ...", [
                        "Nomor pesanan pelanggan dan isi keluhan",
                        "Logo, nama, alamat, telepon, dan email lembaga",
                        "Nama seluruh pelanggan yang pernah mengadu",
                        "Daftar solusi dan konsekuensi transaksi",
                    ], 1, "Kop surat memuat identitas resmi pengirim, seperti logo, nama, alamat, telepon, dan email."),
                    $question("Penulisan tanggal surat yang sesuai materi adalah ...", [
                        "14-08-'25",
                        "14/08/25.",
                        "14 Agustus 2025",
                        "Agustus 14, '25.",
                    ], 2, "Tanggal surat menggunakan nama bulan dengan huruf dan tahun lengkap, tanpa titik di akhir."),
                    $question("Nomor surat 123/CS/VIII/2025 menunjukkan bahwa bagian VIII adalah ...", [
                        "Nomor urut surat",
                        "Kode unit",
                        "Tahun surat",
                        "Bulan Agustus dalam angka Romawi",
                    ], 3, "Dalam contoh nomor surat, 123 adalah nomor urut, CS kode unit, VIII bulan Agustus, dan 2025 tahun."),
                    $question("Jika surat tidak menyertakan dokumen tambahan, bagian lampiran sebaiknya diisi ...", [
                        "Tanda hubung (-)",
                        "Angka nol tanpa keterangan",
                        "Kata 'menyusul' pada setiap surat",
                        "Nama dokumen yang tidak dikirim",
                    ], 0, "Jika tidak ada lampiran, bagian tersebut diisi tanda hubung. Jika ada, jumlah dan satuannya dicantumkan."),
                    $question("Penulisan hal atau perihal dalam surat sebaiknya ...", [
                        "Berisi seluruh kronologi keluhan secara panjang",
                        "Singkat, menyatakan pokok surat, diawali huruf kapital, dan tanpa titik di akhir",
                        "Ditulis dengan huruf kecil seluruhnya dan diakhiri tanda tanya",
                        "Diganti dengan nama petugas penerima surat",
                    ], 1, "Perihal menyatakan inti atau pokok surat secara singkat, berawalan kapital, dan tanpa titik di akhir."),
                    $question("Penulisan alamat tujuan surat yang tepat adalah ...", [
                        "Kepada Yth. kepada Ibu Rani",
                        "Untuk: Ibu Rani, mohon dibaca",
                        "Yth. Ibu Rani Pratiwi, diikuti alamat penerima",
                        "Hai Rani!!!",
                    ], 2, "Alamat tujuan diawali 'Yth.' lalu nama atau jabatan penerima; tidak perlu menambahkan kata 'Kepada'."),
                    $question("Salam pembuka yang sesuai untuk surat resmi adalah ...", [
                        "Hai semuanya!",
                        "Selamat datang!!!",
                        "Dengan hormat.",
                        "Dengan hormat,",
                    ], 3, "Salam pembuka ditulis dengan huruf awal kapital dan diakhiri tanda koma."),
                    $question("Isi surat balasan komplain terdiri atas tiga alinea. Susunan yang tepat adalah ...", [
                        "Pembuka berisi maksud atau rujukan, alinea isi berisi fakta dan keputusan, lalu penutup berisi penegasan serta terima kasih",
                        "Pembuka berisi tanda tangan, isi berisi alamat, dan penutup berisi nomor surat",
                        "Pembuka berisi promosi, isi berisi daftar produk, dan penutup berisi harga",
                        "Pembuka berisi tembusan, isi berisi kop, dan penutup berisi lampiran",
                    ], 0, "Tiga alinea isi surat adalah pembuka, isi, dan penutup dengan fungsi yang berbeda."),
                    $question("Susunan bagian akhir surat yang benar adalah ...", [
                        "Nama jabatan, tembusan, lalu salam pembuka",
                        "Salam penutup, tanda tangan, nama jelas dan jabatan; tembusan dicantumkan bila diperlukan",
                        "Tembusan, kop surat, lalu tanggal",
                        "Nomor surat, lampiran, lalu salam pembuka",
                    ], 1, "Bagian akhir memuat salam penutup, tanda tangan, nama dan jabatan penanggung jawab, serta tembusan bila ada."),
                    $question("Ciri utama bentuk surat full block style adalah ...", [
                        "Tanggal dan penutup selalu berada di kanan",
                        "Alamat tujuan berada di kanan di bawah tanggal",
                        "Semua bagian rata kiri dan alinea tidak menjorok",
                        "Baris kedua setiap alinea selalu menjorok",
                    ], 2, "Full block style menempatkan semua bagian rata kiri, termasuk tanggal, salam penutup, dan tanda tangan, tanpa alinea menjorok."),
                    $question("Sebelum surat balasan komplain dikirim, pemeriksaan akhir yang tepat adalah ...", [
                        "Menghapus nama penerima agar surat dapat digunakan siapa saja",
                        "Mengirim surat sebelum memeriksa ejaan dan tanggal",
                        "Mengabaikan tanda tangan dan arsip surat",
                        "Memeriksa ejaan, nama, dan tanggal, menandatangani, mengirim, lalu mengarsipkan surat",
                    ], 3, "Tahap akhir adalah memeriksa ejaan, nama, tanggal, menandatangani, mengirim, dan mengarsipkan surat."),
                ],
            ],
        ];

        foreach ($catalog as $slot => $data) {
            if (count($data['questions']) !== 20) {
                throw new RuntimeException("Materi {$slot} harus memiliki tepat 20 soal.");
            }
            foreach ($data['questions'] as $index => $item) {
                if (count($item['options']) !== 4 || !array_key_exists($item['correct_index'], $item['options'])) {
                    throw new RuntimeException("Struktur pilihan jawaban tidak valid pada Materi {$slot}, soal ".($index + 1).".");
                }
            }
        }

        DB::transaction(function () use ($catalog): void {
            foreach ($catalog as $slot => $data) {
                $material = LearningMaterial::published()
                    ->where('slot_number', $slot)
                    ->lockForUpdate()
                    ->first();

                if (!$material) {
                    throw new RuntimeException("Materi slot {$slot} belum tersedia atau belum diterbitkan.");
                }

                $linkedQuizzes = $material->quizzes()->lockForUpdate()->get();
                if ($linkedQuizzes->count() > 1) {
                    throw new RuntimeException("Materi slot {$slot} memiliki lebih dari satu quiz terkait. Rapikan relasi quiz terlebih dahulu.");
                }

                $quiz = $linkedQuizzes->first();
                if ($quiz && $quiz->attempts()->exists()) {
                    throw new RuntimeException("Quiz Materi {$slot} sudah memiliki riwayat pengerjaan. Seeder tidak akan menimpa soal yang telah digunakan.");
                }

                $quiz ??= new Quiz();
                $quiz->fill([
                    'created_by' => $material->created_by,
                    'learning_material_id' => $material->id,
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'stage' => null,
                    'duration_minutes' => 20,
                    'status' => 'published',
                    'published_at' => now(),
                ]);
                $quiz->save();

                $quiz->questions()->delete();

                foreach ($data['questions'] as $questionIndex => $item) {
                    $savedQuestion = $quiz->questions()->create([
                        'question' => $item['question'],
                        'points' => 5,
                        'explanation' => $item['explanation'],
                        'position' => $questionIndex + 1,
                    ]);

                    foreach ($item['options'] as $optionIndex => $label) {
                        $savedQuestion->options()->create([
                            'label' => $label,
                            'is_correct' => $optionIndex === $item['correct_index'],
                            'position' => $optionIndex + 1,
                        ]);
                    }
                }
            }
        });
    }
}
