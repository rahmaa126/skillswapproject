<?php

namespace Database\Seeders;

use App\Models\BattleQuestion;
use App\Models\Skill;
use App\Models\SkillCategory;
use Illuminate\Database\Seeder;

class MultidisciplinarySkillsSeeder extends Seeder
{
    public function run(): void
    {
        $structure = [
            'Pelajaran SD (Sekolah Dasar)' => [
                ['name' => 'Matematika Dasar SD (Operasi Bilangan & Geometri)', 'desc' => 'Operasi penjumlahan, pengurangan, perkalian, pembagian, pecahan dasar, dan bangun datar sederhana'],
                ['name' => 'Ilmu Pengetahuan Alam (IPA) SD', 'desc' => 'Mengenal bagian tubuh tumbuhan/hewan, metamorfosis, ekosistem sederhana, dan wujud benda'],
                ['name' => 'Bahasa Indonesia SD (Membaca & Menulis)', 'desc' => 'Membaca lancar, pemahaman isi bacaan, menyusun kalimat efektif, dan tanda baca dasar'],
                ['name' => 'Pendidikan Pancasila & Kewarganegaraan (PPKn) SD', 'desc' => 'Simbol dan sila Pancasila, hak dan kewajiban anak di rumah/sekolah, serta toleransi keberagaman'],
                ['name' => 'Bahasa Inggris Dasar SD (Vocabulary & Phonics)', 'desc' => 'Pengenalan kosakata benda sekitar, angka, warna, sapaan dasar, dan pengucapan fonetik'],
                ['name' => 'Ilmu Pengetahuan Sosial (IPS) SD', 'desc' => 'Mengenal lingkungan alam, peta pulau Indonesia, keragaman budaya suku bangsa, dan kegiatan ekonomi sederhana'],
                ['name' => 'Calistung Ceria (Membaca, Menulis & Berhitung)', 'desc' => 'Pengenalan huruf abjad, mengeja suku kata, menulis rapi, dan berhitung angka 1-100 untuk usia dini'],
            ],
            'Pelajaran SMP (Sekolah Menengah Pertama)' => [
                ['name' => 'Matematika SMP (Aljabar, SPLDV & Pythagoras)', 'desc' => 'Operasi bentuk aljabar, persamaan linear dua variabel, teorema Pythagoras, lingkaran, dan bangun ruang'],
                ['name' => 'IPA Terpadu SMP: Fisika (Gaya, Energi & Gelombang)', 'desc' => 'Konsep besaran, Hukum Newton tentang gerak, usaha, energi, tekanan fluida, bunyi, dan optik cahaya'],
                ['name' => 'IPA Terpadu SMP: Biologi (Sistem Organ & Ekosistem)', 'desc' => 'Sistem pencernaan, pernapasan, ekskresi, peredaran darah, fotosintesis tumbuhan, dan pewarisan sifat'],
                ['name' => 'Bahasa Indonesia SMP (Teks Laporan & Fiksi)', 'desc' => 'Struktur teks laporan hasil observasi, teks prosedur, cerpen, puisi, pidato persuasif, dan ejaan EYD'],
                ['name' => 'Bahasa Inggris SMP (Reading & Grammar Tenses)', 'desc' => 'Simple present, past tense, descriptive text, narrative text, dialog percakapan, dan greeting cards'],
                ['name' => 'IPS Terpadu SMP (Sejarah, Geografi & Ekonomi)', 'desc' => 'Letak geografis Indonesia, masa praaksara hingga kolonial, interaksi antarruang, dan motif ekonomi'],
                ['name' => 'Informatika & Komputer (TIK) SMP', 'desc' => 'Berpikir komputasional, algoritma dasar, perangkat keras & lunak, pengolah kata, dan etika internet'],
            ],
            'Pelajaran SMA & SMK' => [
                ['name' => 'Matematika Wajib & Minat SMA (Trigonometri & Kalkulus)', 'desc' => 'Fungsi kuadrat, trigonometri sudut berelasi, vektor, matriks, limit fungsi, turunan, dan integral dasar'],
                ['name' => 'Fisika SMA (Mekanika, Listrik & Termodinamika)', 'desc' => 'Kinematika gerak, dinamika rotasi, fluida statis/dinamis, termodinamika, medan magnet, dan fisika modern'],
                ['name' => 'Kimia SMA (Struktur Atom, Stoikiometri & Larutan)', 'desc' => 'Tabel periodik, ikatan kimia, hukum dasar kimia, stoikiometri, termokimia, asam-basa, dan reaksi redoks'],
                ['name' => 'Biologi SMA (Biologi Sel, Genetika & Metabolisme)', 'desc' => 'Struktur organel sel, enzim & metabolisme (katabolisme/anabolisme), sintesis protein, dan mutasi genetik'],
                ['name' => 'Ekonomi & Akuntansi SMA', 'desc' => 'Mekanisme pasar, pendapatan nasional, APBN/APBD, perdagangan internasional, dan jurnal akuntansi dasar'],
                ['name' => 'Sosiologi & Geografi SMA', 'desc' => 'Struktur sosial, dinamika kelompok, perubahan sosial, litosfer, hidrosfer, atmosfer, dan sistem informasi geografis'],
                ['name' => 'Bahasa Inggris SMA & Persiapan SNBT/UTBK', 'desc' => 'Reading comprehension tingkat lanjut, inference, text analysis, vocabulary enrichment, dan strategi tes UTBK'],
                ['name' => 'Produktif SMK: Teknik Komputer & Jaringan (TKJ)', 'desc' => 'Konfigurasi IP addressing, routing Mikrotik, crimping kabel UTP, instalasi server Linux, dan keamanan jaringan'],
                ['name' => 'Produktif SMK: Akuntansi Kejuruan & Perpajakan', 'desc' => 'Komputer akuntansi (MYOB/Accurate), rekonsiliasi bank, kartu piutang/utang, dan perhitungan PPh badan'],
                ['name' => 'Produktif SMK: Desain Komunikasi Visual (DKV)', 'desc' => 'Nirmana garis/warna, tipografi visual, ilustrasi digital vektor, storyboard animasi, dan layout publikasi'],
                ['name' => 'Produktif SMK: Teknik Otomotif Dasar', 'desc' => 'Prinsip kerja mesin 4-tak/2-tak, sistem bahan bakar injeksi EFI, sistem pengereman, kelistrikan bodi, dan tune-up'],
            ],
            'Kuliah & Akademik Lanjut' => [
                ['name' => 'Kalkulus Lanjut & Aljabar Linier Terapan', 'desc' => 'Turunan parsial, integral lipat, ruang vektor, transformasi linier, nilai eigen (eigenvalues), dan dekomposisi matriks'],
                ['name' => 'Statistika Terapan & Analisis Data Penelitian', 'desc' => 'Distribusi probabilitas, uji hipotesis (t-test, ANOVA), regresi linier berganda, dan pengolahan data SPSS/R'],
                ['name' => 'Struktur Data & Analisis Algoritma', 'desc' => 'Array, linked list, stack, queue, binary search tree, graph traversal (BFS/DFS), dan kompleksitas Big-O'],
                ['name' => 'Metodologi Penelitian & Penulisan Skripsi', 'desc' => 'Perumusan masalah, tinjauan pustaka, teknik sampling, instrumen kuantitatif/kualitatif, dan sitasi Mendeley'],
                ['name' => 'Teori Ekonomi Makro & Mikro Lanjutan', 'desc' => 'Analisis kurva IS-LM, elastisitas permintaan/penawaran, struktur pasar oligopoli, dan model pertumbuhan ekonomi'],
                ['name' => 'Penulisan Artikel Ilmiah & Jurnal Terindeks', 'desc' => 'Struktur artikel IMRAD (Introduction, Method, Result, Discussion), etika publikasi, dan submission jurnal Scopus/Sinta'],
            ],
            'Teknologi Informasi & Pemrograman' => [
                ['name' => 'Pemrograman Web Dasar (HTML, CSS, JavaScript)', 'desc' => 'Struktur semantik HTML5, styling responsif CSS Flexbox/Grid, manipulasi DOM interaktif dengan JS'],
                ['name' => 'Pengembangan Web dengan PHP & Laravel', 'desc' => 'Routing, Controller MVC, Eloquent ORM relasi database, Blade templating, dan REST API backend'],
                ['name' => 'Pemrograman Python & Skrip Otomasi', 'desc' => 'Sintaks dasar Python, manipulasi string & file, web scraping data, dan otomatisasi tugas repetitif'],
                ['name' => 'Pengembangan Aplikasi Mobile (React Native)', 'desc' => 'Komponen React Native, state management, navigasi screen, styling lintas platform iOS dan Android'],
                ['name' => 'Database SQL & Perancangan Relasi', 'desc' => 'DDL/DML query SQL, normalisasi tabel 1NF-3NF, indexing, join multi-tabel, dan optimasi database'],
                ['name' => 'Dasar Jaringan Komputer & Troubleshooting WiFi', 'desc' => 'IP Address, subnetting, konfigurasi router WiFi rumahan, crimping kabel LAN RJ45, dan pengamanan sandi'],
                ['name' => 'Version Control dengan Git & GitHub', 'desc' => 'Git commit, branch, merge, pull request, mengatasi conflict merge, dan kolaborasi tim di repository GitHub'],
            ],
            'Desain Grafis & Multimedia' => [
                ['name' => 'Desain Grafis Canva Pro', 'desc' => 'Desain poster, flyer, banner medsos, thumbnail YouTube, dan presentasi instan berkelas'],
                ['name' => 'Adobe Photoshop (Photo Editing & Retouch)', 'desc' => 'Manipulasi gambar, seleksi layer masking, color grading, dan retouching foto potret/produk'],
                ['name' => 'Adobe Illustrator (Vektor & Logo Branding)', 'desc' => 'Pembuatan logo geometris, ilustrasi vektor resolusi tinggi, tipografi, dan brand guideline'],
                ['name' => 'UI/UX Design dengan Figma', 'desc' => 'Wireframing, pembuatan desain sistem komponen, prototipe interaktif aplikasi, dan user journey'],
                ['name' => '3D Modeling Pemula dengan Blender', 'desc' => 'Navigasi viewport 3D, mesh modeling dasar, penerapan material tekstur, dan rendering cycles'],
            ],
            'Bahasa Asing & Komunikasi' => [
                ['name' => 'Bahasa Inggris Percakapan Sehari-hari', 'desc' => 'Lancar ngobrol bahasa Inggris santai, pronunciation, idiom umum, dan respon spontan'],
                ['name' => 'Bahasa Inggris Bisnis & Korespondensi Email', 'desc' => 'Menulis email formal profesional, meeting internasional, negosiasi, dan presentasi kerja'],
                ['name' => 'Persiapan Tes TOEFL & IELTS', 'desc' => 'Strategi listening, reading, writing, dan tips skor tinggi tes standarisasi bahasa internasional'],
                ['name' => 'Bahasa Jepang Percakapan & JLPT', 'desc' => 'Huruf Hiragana, Katakana, Kanji dasar, tata bahasa, dan percakapan kontekstual'],
                ['name' => 'Bahasa Mandarin Bisnis & HSK', 'desc' => 'Pinyin, nada bicara empat intonasi, karakter Hanzi umum, dan percakapan transaksi dagang'],
                ['name' => 'Bahasa Korea Sehari-hari & Hangeul', 'desc' => 'Belajar membaca Hangeul cepat, kosakata drama/budaya, dan kalimat sapaan sehari-hari'],
                ['name' => 'Public Speaking & Presentasi Percaya Diri', 'desc' => 'Mengatasi rasa gugup panggung, modulasi vokal, bahasa tubuh karismatik, dan memikat perhatian audiens'],
            ],
            'Bisnis, Manajemen & Pemasaran Digital' => [
                ['name' => 'Manajemen Usaha & Kewirausahaan UMKM', 'desc' => 'Validasi ide bisnis, penetapan harga pokok (HPP), strategi operasional toko, dan manajemen stok produk'],
                ['name' => 'Social Media Management (Instagram & TikTok)', 'desc' => 'Strategi kalender konten, riset hashtag relevan, algoritma tren FYP, dan engagement interaktif'],
                ['name' => 'Meta Ads (Facebook & Instagram Ads Berbayar)', 'desc' => 'Target audiens demografi/interest, setting budget iklan, pixel retargeting, dan split testing materi iklan'],
                ['name' => 'Manajemen Toko Online di Marketplace', 'desc' => 'Optimasi judul produk Shopee/Tokopedia, manajemen kampanye flash sale, dan penanganan review pembeli'],
                ['name' => 'Copywriting & Penulisan Iklan Persuasif', 'desc' => 'Formula AIDA, hook menarik perhatian, penulisan caption persuasif, dan penawaran konversi tinggi'],
                ['name' => 'Negosiasi Bisnis & Teknik Sales Closing', 'desc' => 'Mendengarkan aktif kebutuhan prospek, mengatasi keberatan (handling objections), dan penutupan transaksi'],
            ],
            'Administrasi, Akuntansi & Keuangan' => [
                ['name' => 'Administrasi Perkantoran & Arsip Digital', 'desc' => 'Tata kelola surat masuk/keluar, pengarsipan berkas cloud, notulensi rapat efektif, dan etika komunikasi kantor'],
                ['name' => 'Microsoft Excel (VLOOKUP, XLOOKUP & Pivot)', 'desc' => 'Olah data cepat dengan tabel pivot, lookup data antar sheet, conditional formatting, dan kalkulasi otomatis'],
                ['name' => 'Microsoft Excel Lanjutan & Otomasi Formula', 'desc' => 'Formula nested IF, INDEX-MATCH, manipulasi teks kompleks, data validation, dan dashboard visual dinamis'],
                ['name' => 'Akuntansi Dasar & Siklus Pembukuan', 'desc' => 'Persamaan dasar akuntansi, jurnal umum, buku besar, neraca saldo, dan laporan laba-rugi operasional'],
                ['name' => 'Perpajakan Indonesia (PPh 21, PPh 23, PPN & SPT)', 'desc' => 'Perhitungan PPh 21 karyawan, PPh 23, PPN 11%, dan pelaporan e-Faktur/e-SPT resmi DJP'],
                ['name' => 'Manajemen Keuangan Pribadi & Investasi Pemula', 'desc' => 'Penyusunan dana darurat, alokasi budgeting 50-30-20, instrumen reksadana, emas, dan saham defensif'],
            ],
            'Fotografi & Videografi' => [
                ['name' => 'Fotografi Smartphone & Produk Jualan Online', 'desc' => 'Pencahayaan alami jendela, sudut angle menarik, penataan latar belakang, dan editing cepat di HP'],
                ['name' => 'Fotografi Kamera DSLR & Mirrorless', 'desc' => 'Segitiga eksposur (ISO, Shutter Speed, Aperture), komposisi rule of thirds, depth of field, dan format RAW'],
                ['name' => 'Videografi & Sinematografi Kreatif', 'desc' => 'B-roll shots dinamis, gimbal stabilizer movements, storytelling visual, dan pengaturan audio mikrofon'],
                ['name' => 'Video Editing CapCut (Reels & TikTok Viral)', 'desc' => 'Editing video vertikal ritmis, transisi tren, efek suara, teks otomatis, dan sinkronisasi beat lagu'],
                ['name' => 'Adobe Premiere Pro & Color Grading Film', 'desc' => 'Timeline editing video multi-track, transisi profesional, color balancing LUTs, dan ekspor 4K'],
            ],
            'Kuliner & Tata Boga' => [
                ['name' => 'Memasak Masakan Tradisional Nusantara', 'desc' => 'Racikan bumbu rempah dasar, teknik menumis, gulai, rendang, dan aneka sambal khas Nusantara'],
                ['name' => 'Baking, Roti & Pastry Modern', 'desc' => 'Teknik adonan ragi, proofing roti lembut, croissant flakiness, pastry puff, dan cookies'],
                ['name' => 'Barista & Peracikan Kopi (Manual Brew)', 'desc' => 'Metode seduh V60, French Press, Aeropress, kalibrasi grind size, dan latte art dasar'],
                ['name' => 'Resep Makanan Sehat & Meal Prep Diet', 'desc' => 'Porsi gizi seimbang, hitung kalori harian, penyimpanan meal prep mingguan higienis'],
            ],
            'Kriya, Kerajinan Tangan & Musik' => [
                ['name' => 'Menjahit Pakaian & Pembuatan Pola Busana', 'desc' => 'Pengukuran badan, memotong kain presisi, pengoperasian mesin jahit, dan obras tepi rapi'],
                ['name' => 'Merajut & Crochet Benang Wol', 'desc' => 'Teknik tusuk rantai (chain), single/double crochet, merajut syal, tas rajut, dan amigurumi lucu'],
                ['name' => 'Melukis Cat Air & Akrilik Kanvas', 'desc' => 'Teknik wet-on-wet, gradasi warna pastel, blending akrilik kuas, dan pencahayaan lukisan'],
                ['name' => 'Gitar Akustik & Fingerstyle', 'desc' => 'Kunci dasar, teknik petikan melodi, strumming ritmik, dan memainkan lagu favorit'],
                ['name' => 'Piano & Keyboard Pemula', 'desc' => 'Membaca partitur/kunci nada, posisi jari tangga nada, dan akord pengiring lagu pop/klasik'],
                ['name' => 'Olah Vokal & Bernyanyi', 'desc' => 'Pernapasan diafragma, artikulasi nada, menjaga kestabilan pitch, dan perluasan range vokal'],
            ],
            'Kebugaran, Olahraga & Kesehatan' => [
                ['name' => 'Fitness & Latihan Angkat Beban (Gym)', 'desc' => 'Form latihan tepat, compound movements (squat, bench, deadlift), dan pola hipertrofi otot'],
                ['name' => 'Yoga, Peregangan & Meditasi Relaksasi', 'desc' => 'Pose asana dasar, fleksibilitas tubuh, pernapasan pranayama, dan pelepasan stres mental'],
                ['name' => 'Kalistenik & Latihan Bodyweight', 'desc' => 'Pull-up, push-up variasi, dips, handstand balance, dan kekuatan inti tanpa alat berat'],
                ['name' => 'Nutrisi Olahraga & Pola Makan Seimbang', 'desc' => 'Makronutrisi (karbohidrat, protein, lemak), hidrasi atletis, dan perencanaan defisit/surplus kalori'],
            ],
        ];

        foreach ($structure as $catName => $skills) {
            $cat = SkillCategory::firstOrCreate(['name' => $catName]);

            foreach ($skills as $s) {
                Skill::firstOrCreate(
                    ['name' => $s['name']],
                    [
                        'category_id' => $cat->id,
                        'description' => $s['desc'],
                        'is_active' => 1,
                    ]
                );
            }
        }
    }
}
