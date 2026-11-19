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
        // 1. Kategori Multidisiplin Lengkap
        $categoriesData = [
            'Akuntansi & Keuangan' => [
                ['name' => 'Microsoft Excel & Pemodelan Finansial', 'desc' => 'Formula finansial, proyeksi arus kas, NPV, IRR, dan analisis sensitivitas keuangan'],
                ['name' => 'Akuntansi Dasar & Siklus Pembukuan', 'desc' => 'Persamaan dasar akuntansi, jurnal umum, buku besar, neraca saldo, dan laporan keuangan'],
                ['name' => 'Pajak & SPT (Brevet Pajak A/B)', 'desc' => 'Perpajakan Indonesia, PPh 21, PPh 23, PPN, dan pelaporan e-Faktur/e-SPT'],
                ['name' => 'Analisis Laporan Keuangan', 'desc' => 'Rasio likuiditas, solvabilitas, profitabilitas, dan interpretasi kinerja bisnis'],
                ['name' => 'Software Akuntansi (Accurate / Zahir)', 'desc' => 'Operasional software akuntansi komersial, pencatatan transaksi otomatis, dan stok inventaris'],
                ['name' => 'Manajemen Keuangan Bisnis & UMKM', 'desc' => 'Pencatatan kas masuk-keluar, budgeting modal usaha, dan pemisahan keuangan pribadi vs bisnis'],
            ],
            'Administrasi & Produktivitas Kantor' => [
                ['name' => 'Microsoft Excel (VLOOKUP, XLOOKUP & Pivot)', 'desc' => 'Olah data cepat dengan tabel pivot, lookup data antar sheet, dan kalkulasi otomatis'],
                ['name' => 'Microsoft Excel Lanjutan & Dashboard', 'desc' => 'Formula nested IF, INDEX-MATCH, Conditional Formatting, dan dashboard visual interaktif'],
                ['name' => 'Google Sheets & Spreadsheet Otomasi', 'desc' => 'Kolaborasi spreadsheet cloud, fungsi QUERY, IMPORTRANGE, dan integrasi Google Forms'],
                ['name' => 'Microsoft Word & Format Dokumen Resmi', 'desc' => 'Format skripsi/makalah, Mail Merge, penomoran halaman otomatis, dan layout surat dinas'],
                ['name' => 'Microsoft PowerPoint & Slide Pitch Deck', 'desc' => 'Desain slide presentasi profesional, animasi elegan, dan teknik pitching bisnis'],
                ['name' => 'Administrasi Perkantoran & Arsip Digital', 'desc' => 'Tata kelola surat menyurat, pengarsipan berkas digital, notulensi rapat, dan etika kantor'],
            ],
            'Desain Grafis & Multimedia' => [
                ['name' => 'Desain Grafis Canva', 'desc' => 'Desain poster, flyer, banner medsos, banner promosi, dan presentasi instan siap cetak'],
                ['name' => 'Adobe Photoshop (Photo Editing & Retouch)', 'desc' => 'Manipulasi gambar, seleksi layer masking, color grading, dan retouching foto potret/produk'],
                ['name' => 'Adobe Illustrator (Vektor & Logo)', 'desc' => 'Pembuatan logo, ilustrasi vektor resolusi tinggi, tipografi, dan aset branding identitas'],
                ['name' => 'Video Editing (CapCut & Reels/TikTok)', 'desc' => 'Editing video vertikal ritmis, transisi tren, efek suara, teks otomatis, dan ritme musik'],
                ['name' => 'Adobe Premiere Pro & After Effects', 'desc' => 'Timeline editing video horizontal, cut-to-cut, color balancing, dan motion graphics dasar'],
            ],
            'Pemasaran Digital & Konten' => [
                ['name' => 'Social Media Management (Instagram & TikTok)', 'desc' => 'Strategi jadwal posting, riset hashtag, algoritma konten FYP, dan engagement komunitas'],
                ['name' => 'Copywriting & Penulisan Iklan', 'desc' => 'Formula AIDA, hook menarik, penulisan caption persuasif, dan naskah penawaran produk'],
                ['name' => 'Content Creator & Video Pendek', 'desc' => 'Ide konten kreatif, teknik pengambilan gambar dengan HP, storytelling, dan monetisasi'],
                ['name' => 'Search Engine Optimization (SEO)', 'desc' => 'Riset keyword, on-page SEO, optimasi artikel website agar ranking halaman satu Google'],
                ['name' => 'Meta Ads (Facebook & Instagram Ads)', 'desc' => 'Target audiens demografi/interest, setting budget iklan, pixel retargeting, dan split testing'],
                ['name' => 'Google Ads & Analytics', 'desc' => 'Kampanye Search Ads, kata kunci bidding, konversi iklan, dan pelacakan Google Analytics 4'],
            ],
            'Bisnis, Manajemen & Karir' => [
                ['name' => 'Manajemen Usaha & Kewirausahaan UMKM', 'desc' => 'Validasi ide bisnis, penetapan harga jual (HPP), strategi operasional, dan manajemen stok'],
                ['name' => 'Public Speaking & Presentasi Percaya Diri', 'desc' => 'Mengatasi rasa gugup, intonasi vokal, bahasa tubuh, dan memikat perhatian audiens'],
                ['name' => 'Manajemen Waktu & Produktivitas Kerja', 'desc' => 'Metode Pomodoro, Eisenhower Matrix, to-do list terstruktur, dan work-life balance'],
                ['name' => 'Pelayanan Pelanggan (Customer Service)', 'desc' => 'Penanganan komplain pelanggan secara profesional, negosiasi, dan retensi kepuasan konsumen'],
                ['name' => 'Pembuatan CV ATS & Simulasi Interview', 'desc' => 'Format CV lolos screening ATS, jawaban STAR method interview kerja, dan optimasi profil LinkedIn'],
            ],
            'Bahasa Asing & Komunikasi' => [
                ['name' => 'Bahasa Inggris Percakapan Sehari-hari', 'desc' => 'Lancar ngobrol bahasa Inggris santai, pronunciation, idiom umum, dan respon spontan'],
                ['name' => 'Bahasa Inggris Bisnis & Korespondensi', 'desc' => 'Menulis email formal profesional, meeting internasional, negosiasi, dan presentasi kerja'],
                ['name' => 'Persiapan Tes TOEFL / IELTS', 'desc' => 'Strategi listening, reading, writing, dan tips skor tinggi tes standarisasi bahasa'],
                ['name' => 'Bahasa Jepang (JLPT N5-N2)', 'desc' => 'Huruf Hiragana, Katakana, Kanji dasar, tata bahasa, dan percakapan kontekstual'],
                ['name' => 'Bahasa Korea Percakapan', 'desc' => 'Belajar membaca Hangeul cepat, kosakata drama/budaya, dan kalimat sapaan sehari-hari'],
                ['name' => 'Bahasa Mandarin Bisnis (HSK)', 'desc' => 'Pinyin, nada bicara, karakter Hanzi umum, dan percakapan transaksi dagang'],
            ],
            'Fotografi & Videografi' => [
                ['name' => 'Fotografi Smartphone & Produk Jualan', 'desc' => 'Pencahayaan alami, sudut pengambilan (angle), styling produk jualan, dan editing cepat di HP'],
                ['name' => 'Fotografi Kamera DSLR / Mirrorless', 'desc' => 'Segitiga eksposur (ISO, Shutter Speed, Aperture), komposisi rule of thirds, dan manual mode'],
                ['name' => 'Videografi & Sinematografi Kreatif', 'desc' => 'B-roll shots, movement camera, storytelling visual, dan pengaturan audio mikrofon'],
            ],
            'Musik & Seni Audio' => [
                ['name' => 'Gitar Akustik & Fingerstyle', 'desc' => 'Kunci dasar, teknik petikan melodi, strumming ritmik, dan memainkan lagu favorit'],
                ['name' => 'Piano & Keyboard Pemula', 'desc' => 'Membaca partitur/kunci nada, posisi jari tangga nada, dan akord pengiring lagu'],
                ['name' => 'Olah Vokal & Bernyanyi', 'desc' => 'Pernapasan diafragma, artikulasi nada, menjaga kestabilan pitch, dan perluasan range vokal'],
                ['name' => 'Audio Mixing & Podcast Production', 'desc' => 'Perekaman suara jernih, noise reduction, balancing volume, dan mastering podcast'],
            ],
            'Data Science & AI' => [
                ['name' => 'Analisis Data & Visualisasi Tabular', 'desc' => 'Olah data mentah menjadi grafik informatif dengan Excel & visualisasi insight data'],
                ['name' => 'Prompt Engineering & AI Tools', 'desc' => 'Menggunakan AI produktivitas (ChatGPT, Claude, Gemini) untuk otomatisasi riset dan kerjaan'],
            ],
        ];

        foreach ($categoriesData as $catName => $skills) {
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

        // 2. Tambahkan Soal Duel (Battle Questions) untuk Skill Non-Programmer (Excel, Accounting, Design, dll)
        $excelSkill = Skill::where('name', 'like', '%Excel%')->first();
        if ($excelSkill) {
            BattleQuestion::firstOrCreate(
                ['question' => 'Fungsi Excel modern apa yang menggantikan VLOOKUP dengan kemampuan mencari nilai ke kiri maupun kanan tanpa indeks kolom?'],
                [
                    'skill_id' => $excelSkill->id,
                    'options' => ['XLOOKUP', 'HLOOKUP', 'INDEX-MATCH', 'OFFSET'],
                    'correct_option' => 0,
                    'explanation' => 'XLOOKUP adalah fungsi modern di Microsoft Excel 365 yang lebih fleksibel, cepat, dan otomatis mencari data ke segala arah.',
                    'difficulty' => 'medium',
                    'points' => 10,
                    'source' => 'manual',
                    'status' => 'approved',
                ]
            );

            BattleQuestion::firstOrCreate(
                ['question' => 'Simbol apa yang digunakan di Microsoft Excel untuk mengunci referensi sel agar bernilai absolut ($) saat disalin?'],
                [
                    'skill_id' => $excelSkill->id,
                    'options' => ['$ (Tanda Dolar)', '# (Tanda Pagar)', '& (Ampersand)', '% (Persen)'],
                    'correct_option' => 0,
                    'explanation' => 'Tanda $ digunakan untuk membuat referensi sel absolut (misal $A$1) sehingga baris atau kolom tidak bergeser saat diformat.',
                    'difficulty' => 'easy',
                    'points' => 10,
                    'source' => 'manual',
                    'status' => 'approved',
                ]
            );
        }

        $accountingSkill = Skill::where('name', 'like', '%Akuntansi Dasar%')->first();
        if ($accountingSkill) {
            BattleQuestion::firstOrCreate(
                ['question' => 'Manakah rumusan persamaan dasar akuntansi yang benar dan menjadi fondasi neraca keuangan?'],
                [
                    'skill_id' => $accountingSkill->id,
                    'options' => [
                        'Aset = Kewajiban (Liabilitas) + Ekuitas Modal',
                        'Aset = Pendapatan - Beban Operasional',
                        'Ekuitas = Aset + Utang Lancar',
                        'Laba Bersih = Kas Masuk + Modal Saham',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Persamaan dasar akuntansi selalu berimbang: Harta/Aset = Kewajiban/Utang + Modal/Ekuitas pemilik.',
                    'difficulty' => 'easy',
                    'points' => 10,
                    'source' => 'manual',
                    'status' => 'approved',
                ]
            );
        }

        $canvaSkill = Skill::where('name', 'like', '%Canva%')->first();
        if ($canvaSkill) {
            BattleQuestion::firstOrCreate(
                ['question' => 'Format file ekspor mana di Canva yang paling direkomendasikan untuk hasil cetak fisik resolusi tajam dengan opsi CMYK?'],
                [
                    'skill_id' => $canvaSkill->id,
                    'options' => ['PDF Cetak (PDF Print)', 'GIF Animasi', 'JPG Standar 72 DPI', 'MP4 Video'],
                    'correct_option' => 0,
                    'explanation' => 'PDF Cetak mempertahankan resolusi 300 DPI dan mendukung profil warna CMYK untuk percetakan offset profesional.',
                    'difficulty' => 'easy',
                    'points' => 10,
                    'source' => 'manual',
                    'status' => 'approved',
                ]
            );
        }
    }
}
