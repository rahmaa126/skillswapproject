<?php

namespace Database\Seeders;

use App\Models\Skill;
use App\Models\SkillCategory;
use Illuminate\Database\Seeder;

class SkillCatalogSeeder extends Seeder
{
    /**
     * Seed comprehensive skill categories and skills for Umum, Mahasiswa, SMK, SMA, SMP, and SD.
     */
    public function run(): void
    {
        $catalog = [
            'Umum & Keterampilan Praktis' => [
                ['Membuat Roti & Pastry (Baking)', 'Teknik dasar hingga mahir membuat roti, kue, dan pastry rumahan maupun usaha.'],
                ['Barista & Peracik Kopi', 'Pengenalan biji kopi, teknik espresso, pour over V60, dan latte art.'],
                ['Memasak & Kuliner Nusantara', 'Pengolahan bumbu tradisional, teknik memasak masakan rumahan dan nusantara.'],
                ['Make-Up Artist (MUA) & Kecantikan', 'Teknik rias wajah natural, pesta, skincare prep, dan pemilihan warna.'],
                ['Menjahit & Tata Busana', 'Pola dasar pakaian, teknik menjahit mesin, dan permak busana.'],
                ['Fotografi & Videografi', 'Komposisi kamera, pencahayaan, framing, dan teknik pengambilan gambar.'],
                ['Editing Video (CapCut & Premiere)', 'Potong klip, transisi halus, color grading, dan audio sync untuk konten.'],
                ['Desain Grafis (Canva & Photoshop)', 'Membuat poster, konten media sosial, banner, dan materi visual menarik.'],
                ['Public Speaking & MC', 'Teknik vokal, mengatasi gugup, struktur presentasi, dan memandu acara.'],
                ['Microsoft Excel & Office', 'Rumus Excel (VLOOKUP, PivotTable), Word, dan PowerPoint untuk produktivitas.'],
                ['Manajemen Keuangan Pribadi', 'Pengaturan anggaran bulanan, dana darurat, dan perencanaan finansial.'],
                ['Gitar Akustik & Musik', 'Kunci dasar, strumming, fingerstyle, dan membaca notasi lagu.'],
                ['Olahraga, Yoga & Fitness', 'Peregangan tubuh, latihan kebugaran di rumah, dan teknik pernapasan.'],
                ['Kerajinan Tangan & DIY', 'Merajut (crochet), makrame, clay, dan kerajinan kreatif bernilai jual.'],
                ['Berkebun & Hidroponik', 'Menanam sayuran di lahan sempit, sistem hidroponik sederhana, dan perawatan tanaman.'],
            ],
            'Mahasiswa & Karir Profesional' => [
                ['Pemrograman Web (Laravel, PHP & MySQL)', 'Membangun aplikasi web dinamis, REST API, dan manajemen database relasional.'],
                ['Frontend Modern (React, Vue & Tailwind CSS)', 'Pengembangan antarmuka web responsif dan interaktif berbasis komponen.'],
                ['Pengembangan Aplikasi Mobile (React Native & Flutter)', 'Membuat aplikasi Android dan iOS lintas platform siap rilis.'],
                ['Data Science & Machine Learning (Python)', 'Analisis data menggunakan Pandas, visualisasi, dan pemodelan AI dasar.'],
                ['UI/UX Design & Prototyping (Figma)', 'Riset pengguna, wireframe, design system, dan prototipe interaktif.'],
                ['Statistika & Olah Data Skripsi (SPSS / R)', 'Uji validitas, regresi, ANOVA, dan interpretasi data penelitian mahasiswa.'],
                ['Digital Marketing & SEO', 'Strategi konten media sosial, iklan digital, dan optimasi mesin pencari.'],
                ['Penulisan Karya Ilmiah & Jurnal', 'Struktur paper akademik, sitasi Mendeley/Zotero, dan parafrase efektif.'],
                ['Akuntansi Keuangan & Perpajakan', 'Siklus akuntansi, laporan laba rugi, neraca, dan dasar perpajakan.'],
                ['Manajemen Proyek & Kepemimpinan', 'Perencanaan tim, Agile/Scrum, manajemen waktu, dan komunikasi organisasi.'],
                ['Cyber Security Dasar & Jaringan', 'Keamanan aplikasi web, proteksi data, dan dasar arsitektur jaringan.'],
            ],
            'Bahasa Asing & Komunikasi' => [
                ['Bahasa Inggris Sehari-hari & Speaking', 'Latihan percakapan sehari-hari, pelafalan, dan kosakata aktif.'],
                ['Bahasa Inggris Bisnis & Presentasi', 'Penulisan email profesional, rapat kerja, dan wawancara kerja.'],
                ['Persiapan TOEFL & IELTS', 'Strategi listening, structure, reading, dan writing untuk skor tinggi.'],
                ['Bahasa Jepang (Hiragana, Katakana & JLPT)', 'Membaca huruf Jepang, tata bahasa dasar, dan percakapan praktis.'],
                ['Bahasa Korea (Hangul & Percakapan)', 'Pengenalan abjad Hangul, ungkapan harian, dan budaya komunikasi Korea.'],
                ['Bahasa Mandarin Dasar', 'Pengenalan nada (pinyin), kosakata harian, dan percakapan dasar.'],
                ['Bahasa Arab Dasar', 'Kosakata dasar, tata bahasa Arab (nahwu sharaf ringan), dan percakapan.'],
            ],
            'SMK (Sekolah Menengah Kejuruan)' => [
                ['SMK: Teknik Komputer & Jaringan (TKJ)', 'Konfigurasi MikroTik, LAN/WAN, crimping kabel, dan administrasi server.'],
                ['SMK: Rekayasa Perangkat Lunak (RPL)', 'Algoritma pemrograman, CRUD web/desktop, dan perancangan basis data.'],
                ['SMK: Desain Komunikasi Visual (DKV)', 'Ilustrasi vektor, tipografi, branding produk, dan layout percetakan.'],
                ['SMK: Akuntansi & Keuangan Lembaga', 'Jurnal umum, buku besar, MYOB/Spreadsheet akuntansi, dan kas kecil.'],
                ['SMK: Otomatisasi Perkantoran (OTKP)', 'Korespondensi surat menyurat, kearsipan digital, dan administrasi kantor.'],
                ['SMK: Teknik Kendaraan Ringan (Otomotif)', 'Sistem mesin mobil, kelistrikan dasar otomotif, dan perawatan berkala.'],
                ['SMK: Elektronika & Mikrokontroler (Arduino)', 'Rangkaian elektronika, sensor, dan pemrograman IoT dasar dengan Arduino.'],
                ['SMK: Tata Boga & Perhotelan', 'Teknik pengolahan makanan kontinental/nusantara, table manner, dan pelayanan.'],
                ['SMK: Teknik Sepeda Motor', 'Servis injeksi, sistem pengereman, transmisi, dan kelistrikan motor.'],
                ['SMK: Bisnis Daring & Pemasaran', 'Pengelolaan toko online, copywriting produk, dan layanan pelanggan.'],
            ],
            'SMA / MA & Persiapan UTBK-SNBT' => [
                ['SMA: Matematika Wajib & Peminatan', 'Aljabar, trigonometri, kalkulus dasar, matriks, dan peluang.'],
                ['SMA: Fisika (Mekanika, Listrik & Optik)', 'Hukum Newton, usaha energi, rangkaian listrik, dan gelombang.'],
                ['SMA: Kimia (Stoikiometri & Reaksi)', 'Struktur atom, ikatan kimia, stoikiometri, dan kesetimbangan reaksi.'],
                ['SMA: Biologi (Sel, Genetika & Ekosistem)', 'Biologi sel, metabolisme, pewarisan sifat, dan sistem organ manusia.'],
                ['SMA: Ekonomi & Akuntansi Dasar', 'Permintaan-penawaran, kebijakan moneter, dan persamaan dasar akuntansi.'],
                ['SMA: Sosiologi & Geografi', 'Interaksi sosial, dinamika masyarakat, peta, dan fenomena geosfer.'],
                ['SMA: Bahasa Inggris & Literasi UTBK', 'Pemahaman teks bacaan akademik, ide pokok, dan inferensi soal SNBT.'],
                ['SMA: Bahasa Indonesia & Penalaran Umum', 'EYD/PUEBI, kalimat efektif, silogisme, dan penalaran analitis UTBK.'],
            ],
            'SMP / MTs (Sekolah Menengah Pertama)' => [
                ['SMP: Matematika (Aljabar & Geometri)', 'Bilangan bulat, aljabar linear, teorema Pythagoras, dan bangun ruang.'],
                ['SMP: IPA Terpadu (Fisika & Biologi Dasar)', 'Besaran & satuan, gerak, klasifikasi makhluk hidup, dan ekosistem.'],
                ['SMP: IPS Terpadu (Sejarah, Geografi & Ekonomi)', 'Keragaman budaya, peta Indonesia, kegiatan ekonomi, dan sejarah nasional.'],
                ['SMP: Bahasa Inggris Dasar & Grammar', 'Tenses dasar, perkenalan, membaca teks pendek, dan kosakata sekolah.'],
                ['SMP: Bahasa Indonesia & Mengarang', 'Teks deskripsi, narasi, pidato singkat, dan kaidah penulisan baku.'],
                ['SMP: Informatika & Logika Pemrograman', 'Berpikir komputasional, Scratch/Blockly, dan literasi digital aman.'],
                ['SMP: Seni Budaya & Keterampilan', 'Seni rupa dasar, seni musik daerah, dan prakarya kreatif.'],
            ],
            'SD / MI (Sekolah Dasar)' => [
                ['SD: Matematika Dasar (Berhitung & Pecahan)', 'Penjumlahan, pengurangan, perkalian, pembagian, pecahan, dan soal cerita.'],
                ['SD: Membaca, Menulis & Berhitung (Calistung)', 'Mengenal huruf, suku kata, membaca lancar, dan berhitung menyenangkan.'],
                ['SD: Ilmu Pengetahuan Alam (IPA) Dasar', 'Mengenal tumbuhan, hewan, panca indera, energi, dan tata surya.'],
                ['SD: Ilmu Pengetahuan Sosial (IPS) Dasar', 'Mengenal lingkungan sekitar, peta provinsi, pahlawan, dan profesi.'],
                ['SD: Bahasa Inggris Anak & Kosakata', 'Nama warna, angka, hewan, sapaan sehari-hari, dan lagu edukatif.'],
                ['SD: Bahasa Indonesia & Pemahaman Bacaan', 'Membaca cerita anak, menentukan ide pokok, dan menulis kalimat sederhana.'],
                ['SD: Menggambar, Mewarnai & Kreativitas', 'Teknik mewarnai krayon/pensil warna, origami, dan menggambar bentuk dasar.'],
                ['SD: Pendidikan Karakter & Mengaji Dasar', 'Etika sopan santun, kejujuran, kerja sama, dan membaca huruf hijaiyah.'],
            ],
        ];

        foreach ($catalog as $categoryName => $skills) {
            $category = SkillCategory::firstOrCreate(['name' => $categoryName]);

            foreach ($skills as [$skillName, $description]) {
                Skill::updateOrCreate(
                    ['name' => $skillName],
                    [
                        'category_id' => $category->id,
                        'description' => $description,
                        'is_active' => 1,
                    ]
                );
            }
        }
    }
}
