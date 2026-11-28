<?php

namespace App\Services;

class PracticeQuestionBank
{
    /**
     * Generate 10 tiered and rotating practice questions ordered from easiest (introductory) to hardest.
     */
    public static function getQuestions(string $skillName, ?string $categoryName = null, int $count = 10): array
    {
        $domain = self::detectDomain($skillName, $categoryName);
        $tiers = self::getTierPoolsForDomain($domain, $skillName);

        $easyPool = $tiers['easy'] ?? [];
        $mediumPool = $tiers['medium'] ?? [];
        $hardPool = $tiers['hard'] ?? [];

        // Shuffle each tier so that repeated practice with the same skill rotates questions!
        shuffle($easyPool);
        shuffle($mediumPool);
        shuffle($hardPool);

        // Select 4 Easy (Level 1: Pengenalan), 4 Medium (Level 2: Pemahaman), 2 Hard (Level 3: Tingkat Lanjut)
        $selectedEasy = array_slice($easyPool, 0, 4);
        $selectedMedium = array_slice($mediumPool, 0, 4);
        $selectedHard = array_slice($hardPool, 0, 2);

        // Fallback fill if any tier has fewer questions
        $combined = array_merge($selectedEasy, $selectedMedium, $selectedHard);
        if (count($combined) < $count) {
            $fallbackUniversal = self::getUniversalFallback($skillName);
            shuffle($fallbackUniversal);
            $combined = array_merge($combined, array_slice($fallbackUniversal, 0, $count - count($combined)));
        }

        // Ensure exactly $count questions
        $finalSelected = array_slice($combined, 0, $count);

        $result = [];
        foreach ($finalSelected as $idx => $q) {
            $options = $q['options'];
            $correctText = $options[$q['correct_option']];
            shuffle($options);
            $newCorrectIdx = array_search($correctText, $options, true);

            $diff = $q['difficulty'] ?? ($idx < 4 ? 'easy' : ($idx < 8 ? 'medium' : 'hard'));
            $levelLabel = match ($diff) {
                'easy' => 'Level 1: Pengenalan Dasar',
                'medium' => 'Level 2: Pemahaman & Praktik',
                'hard' => 'Level 3: Penerapan Tingkat Lanjut',
                default => 'Level 1: Pengenalan Dasar'
            };

            $result[] = [
                'id' => 2000 + $idx + 1,
                'question' => $q['question'],
                'options' => array_values($options),
                'correct_option' => $newCorrectIdx !== false ? (int) $newCorrectIdx : 0,
                'explanation' => $q['explanation'],
                'points' => 15,
                'difficulty' => $diff,
                'level_label' => $levelLabel,
            ];
        }

        return $result;
    }

    /**
     * Detect domain with STRICT subject-level precision based on skill name first.
     */
    protected static function detectDomain(string $skillName, ?string $categoryName): string
    {
        $s = strtolower($skillName);
        $c = strtolower($categoryName ?? '');

        // 1. Pelajaran SMA & SMK (Specific Subjects First!)
        if (str_contains($s, 'ekonomi') || (str_contains($s, 'akuntansi') && (str_contains($s, 'sma') || str_contains($c, 'sma')))) {
            return 'SMA_EKONOMI_AKUNTANSI';
        }
        if (str_contains($s, 'fisika') && (str_contains($s, 'sma') || str_contains($c, 'sma'))) {
            return 'SMA_FISIKA';
        }
        if (str_contains($s, 'kimia') && (str_contains($s, 'sma') || str_contains($c, 'sma'))) {
            return 'SMA_KIMIA';
        }
        if (str_contains($s, 'biologi') && (str_contains($s, 'sma') || str_contains($c, 'sma'))) {
            return 'SMA_BIOLOGI';
        }
        if (str_contains($s, 'matematika') && (str_contains($s, 'sma') || str_contains($s, 'trigonometri') || str_contains($c, 'sma'))) {
            return 'SMA_MATEMATIKA';
        }
        if (str_contains($s, 'sosiologi') || str_contains($s, 'geografi')) {
            return 'SMA_SOSIOLOGI_GEOGRAFI';
        }
        if (str_contains($s, 'inggris') && (str_contains($s, 'sma') || str_contains($s, 'utbk') || str_contains($s, 'snbt') || str_contains($c, 'sma'))) {
            return 'SMA_BAHASA_INGGRIS';
        }
        if (str_contains($s, 'tkj') || (str_contains($s, 'jaringan') && str_contains($s, 'smk'))) {
            return 'SMK_TKJ';
        }
        if (str_contains($s, 'akuntansi kejuruan') || (str_contains($s, 'akuntansi') && str_contains($s, 'smk'))) {
            return 'SMK_AKUNTANSI';
        }
        if (str_contains($s, 'dkv') || str_contains($s, 'desain komunikasi visual')) {
            return 'SMK_DKV';
        }
        if (str_contains($s, 'otomotif')) {
            return 'SMK_OTOMOTIF';
        }

        // 2. Pelajaran SMP (Specific Subjects First!)
        if (str_contains($s, 'matematika') && (str_contains($s, 'smp') || str_contains($s, 'aljabar') || str_contains($s, 'pythagoras') || str_contains($c, 'smp'))) {
            return 'SMP_MATEMATIKA';
        }
        if (str_contains($s, 'fisika') && (str_contains($s, 'smp') || str_contains($c, 'smp'))) {
            return 'SMP_IPA_FISIKA';
        }
        if (str_contains($s, 'biologi') && (str_contains($s, 'smp') || str_contains($c, 'smp'))) {
            return 'SMP_IPA_BIOLOGI';
        }
        if (str_contains($s, 'bahasa indonesia') && (str_contains($s, 'smp') || str_contains($c, 'smp'))) {
            return 'SMP_BAHASA_INDONESIA';
        }
        if (str_contains($s, 'inggris') && (str_contains($s, 'smp') || str_contains($c, 'smp'))) {
            return 'SMP_BAHASA_INGGRIS';
        }
        if (str_contains($s, 'ips') && (str_contains($s, 'smp') || str_contains($c, 'smp'))) {
            return 'SMP_IPS';
        }
        if ((str_contains($s, 'informatika') || str_contains($s, 'tik')) && (str_contains($s, 'smp') || str_contains($c, 'smp'))) {
            return 'SMP_INFORMATIKA';
        }

        // 3. Pelajaran SD (Specific Subjects First!)
        if (str_contains($s, 'matematika') && (str_contains($s, 'sd') || str_contains($c, 'sd'))) {
            return 'SD_MATEMATIKA';
        }
        if ((str_contains($s, 'ipa') || str_contains($s, 'alam')) && (str_contains($s, 'sd') || str_contains($c, 'sd'))) {
            return 'SD_IPA';
        }
        if (str_contains($s, 'bahasa indonesia') && (str_contains($s, 'sd') || str_contains($c, 'sd'))) {
            return 'SD_BAHASA_INDONESIA';
        }
        if (str_contains($s, 'ppkn') || str_contains($s, 'pancasila')) {
            return 'SD_PPKN';
        }
        if (str_contains($s, 'inggris') && (str_contains($s, 'sd') || str_contains($c, 'sd') || str_contains($s, 'phonics'))) {
            return 'SD_BAHASA_INGGRIS';
        }
        if (str_contains($s, 'ips') && (str_contains($s, 'sd') || str_contains($c, 'sd'))) {
            return 'SD_IPS';
        }
        if (str_contains($s, 'calistung')) {
            return 'SD_CALISTUNG';
        }

        // 4. Kuliah & Akademik Lanjut
        if (str_contains($s, 'kalkulus lanjut') || str_contains($s, 'aljabar linier')) {
            return 'KULIAH_KALKULUS';
        }
        if (str_contains($s, 'statistika terapan') || (str_contains($s, 'statistika') && str_contains($c, 'kuliah'))) {
            return 'KULIAH_STATISTIKA';
        }
        if (str_contains($s, 'struktur data') || str_contains($s, 'algoritma')) {
            return 'KULIAH_STRUKTUR_DATA';
        }
        if (str_contains($s, 'metodologi penelitian') || str_contains($s, 'skripsi')) {
            return 'KULIAH_METODOLOGI';
        }
        if (str_contains($s, 'makro') || str_contains($s, 'mikro')) {
            return 'KULIAH_EKONOMI';
        }
        if (str_contains($s, 'jurnal') || str_contains($s, 'artikel ilmiah')) {
            return 'KULIAH_JURNAL';
        }

        // 5. Keahlian Umum & Profesional
        if (str_contains($s, 'excel')) {
            return 'UMUM_EXCEL';
        }
        if (str_contains($s, 'pajak') || str_contains($s, 'spt')) {
            return 'UMUM_PAJAK';
        }
        if (str_contains($s, 'akuntansi') || str_contains($s, 'pembukuan')) {
            return 'UMUM_AKUNTANSI';
        }
        if (str_contains($s, 'administrasi') || str_contains($s, 'perkantoran')) {
            return 'UMUM_ADMINISTRASI';
        }
        if (str_contains($s, 'canva')) {
            return 'UMUM_CANVA';
        }
        if (str_contains($s, 'photoshop')) {
            return 'UMUM_PHOTOSHOP';
        }
        if (str_contains($s, 'illustrator')) {
            return 'UMUM_ILLUSTRATOR';
        }
        if (str_contains($s, 'figma') || str_contains($s, 'ui/ux')) {
            return 'UMUM_FIGMA';
        }
        if (str_contains($s, 'blender') || str_contains($s, '3d')) {
            return 'UMUM_BLENDER';
        }
        if (str_contains($s, 'capcut')) {
            return 'UMUM_CAPCUT';
        }
        if (str_contains($s, 'premiere')) {
            return 'UMUM_PREMIERE';
        }
        if (str_contains($s, 'foto') || str_contains($s, 'kamera') || str_contains($s, 'dslr')) {
            return 'UMUM_FOTOGRAFI';
        }
        if (str_contains($s, 'kopi') || str_contains($s, 'barista')) {
            return 'UMUM_KOPI';
        }
        if (str_contains($s, 'baking') || str_contains($s, 'roti') || str_contains($s, 'pastry')) {
            return 'UMUM_BAKING';
        }
        if (str_contains($s, 'masak') || str_contains($s, 'kuliner')) {
            return 'UMUM_KULINER_MASAK';
        }
        if (str_contains($s, 'gitar')) {
            return 'UMUM_GITAR';
        }
        if (str_contains($s, 'piano') || str_contains($s, 'keyboard')) {
            return 'UMUM_PIANO';
        }
        if (str_contains($s, 'vokal') || str_contains($s, 'nyanyi')) {
            return 'UMUM_VOKAL';
        }
        if (str_contains($s, 'jahit')) {
            return 'UMUM_JAHIT';
        }
        if (str_contains($s, 'fitness') || str_contains($s, 'gym') || str_contains($s, 'beban')) {
            return 'UMUM_FITNESS';
        }
        if (str_contains($s, 'yoga')) {
            return 'UMUM_YOGA';
        }
        if (str_contains($s, 'jepang') || str_contains($s, 'jlpt')) {
            return 'UMUM_JEPANG';
        }
        if (str_contains($s, 'mandarin') || str_contains($s, 'hsk')) {
            return 'UMUM_MANDARIN';
        }
        if (str_contains($s, 'korea') || str_contains($s, 'hangeul')) {
            return 'UMUM_KOREA';
        }
        if (str_contains($s, 'inggris') || str_contains($s, 'english') || str_contains($s, 'toefl') || str_contains($s, 'ielts')) {
            return 'UMUM_INGGRIS';
        }
        if (str_contains($s, 'laravel') || str_contains($s, 'php') || str_contains($s, 'react') || str_contains($s, 'web') || str_contains($s, 'html') || str_contains($s, 'javascript')) {
            return 'UMUM_WEB';
        }
        if (str_contains($s, 'python')) {
            return 'UMUM_PYTHON';
        }
        if (str_contains($s, 'sql') || str_contains($s, 'database')) {
            return 'UMUM_SQL';
        }
        if (str_contains($s, 'git')) {
            return 'UMUM_GIT';
        }
        if (str_contains($s, 'jaringan') || str_contains($s, 'wifi')) {
            return 'UMUM_JARINGAN';
        }
        if (str_contains($s, 'copywriting')) {
            return 'UMUM_COPYWRITING';
        }
        if (str_contains($s, 'marketing') || str_contains($s, 'ads') || str_contains($s, 'pemasaran') || str_contains($s, 'bisnis')) {
            return 'UMUM_MARKETING';
        }

        return 'UNIVERSAL';
    }

    /**
     * Routing to exact question pool by domain.
     */
    protected static function getTierPoolsForDomain(string $domain, string $skillName): array
    {
        return match ($domain) {
            'SMA_EKONOMI_AKUNTANSI' => self::getSmaEkonomiPool(),
            'SMA_FISIKA' => self::getSmaFisikaPool(),
            'SMA_KIMIA' => self::getSmaKimiaPool(),
            'SMA_BIOLOGI' => self::getSmaBiologiPool(),
            'SMA_MATEMATIKA' => self::getSmaMatematikaPool(),
            'SMA_SOSIOLOGI_GEOGRAFI' => self::getSmaSosiologiPool(),
            'SMA_BAHASA_INGGRIS' => self::getSmaInggrisPool(),
            'SMK_TKJ' => self::getSmkTkjPool(),
            'SMK_AKUNTANSI' => self::getSmkAkuntansiPool(),
            'SMK_DKV' => self::getSmkDkvPool(),
            'SMK_OTOMOTIF' => self::getSmkOtomotifPool(),

            'SMP_MATEMATIKA' => self::getSmpMatematikaPool(),
            'SMP_IPA_FISIKA' => self::getSmpFisikaPool(),
            'SMP_IPA_BIOLOGI' => self::getSmpBiologiPool(),
            'SMP_BAHASA_INDONESIA' => self::getSmpBahasaIndonesiaPool(),
            'SMP_BAHASA_INGGRIS' => self::getSmpInggrisPool(),
            'SMP_IPS' => self::getSmpIpsPool(),
            'SMP_INFORMATIKA' => self::getSmpInformatikaPool(),

            'SD_MATEMATIKA' => self::getSdMatematikaPool(),
            'SD_IPA' => self::getSdIpaPool(),
            'SD_BAHASA_INDONESIA' => self::getSdBahasaIndonesiaPool(),
            'SD_PPKN' => self::getSdPpknPool(),
            'SD_BAHASA_INGGRIS' => self::getSdInggrisPool(),
            'SD_IPS' => self::getSdIpsPool(),
            'SD_CALISTUNG' => self::getSdCalistungPool(),

            'KULIAH_KALKULUS' => self::getKuliahKalkulusPool(),
            'KULIAH_STATISTIKA' => self::getKuliahStatistikaPool(),
            'KULIAH_STRUKTUR_DATA' => self::getKuliahStrukturDataPool(),
            'KULIAH_METODOLOGI' => self::getKuliahMetodologiPool(),
            'KULIAH_EKONOMI' => self::getKuliahEkonomiPool(),
            'KULIAH_JURNAL' => self::getKuliahJurnalPool(),

            'UMUM_EXCEL' => self::getExcelPool(),
            'UMUM_AKUNTANSI' => self::getAkuntansiPool(),
            'UMUM_PAJAK' => self::getPajakPool(),
            'UMUM_ADMINISTRASI' => self::getAdministrasiPool(),
            'UMUM_CANVA' => self::getCanvaPool(),
            'UMUM_PHOTOSHOP' => self::getPhotoshopPool(),
            'UMUM_ILLUSTRATOR' => self::getIllustratorPool(),
            'UMUM_FIGMA' => self::getFigmaPool(),
            'UMUM_BLENDER' => self::getBlenderPool(),
            'UMUM_CAPCUT' => self::getCapcutPool(),
            'UMUM_PREMIERE' => self::getPremierePool(),
            'UMUM_FOTOGRAFI' => self::getFotografiPool(),
            'UMUM_WEB' => self::getWebDevPool(),
            'UMUM_PYTHON' => self::getPythonPool(),
            'UMUM_SQL' => self::getSqlPool(),
            'UMUM_GIT' => self::getGitPool(),
            'UMUM_JARINGAN' => self::getJaringanPool(),
            'UMUM_INGGRIS' => self::getInggrisUmumPool(),
            'UMUM_JEPANG' => self::getJepangPool(),
            'UMUM_MANDARIN' => self::getMandarinPool(),
            'UMUM_KOREA' => self::getKoreaPool(),
            'UMUM_MARKETING' => self::getMarketingPool(),
            'UMUM_COPYWRITING' => self::getCopywritingPool(),
            'UMUM_KULINER_MASAK' => self::getMasakPool(),
            'UMUM_KOPI' => self::getKopiPool(),
            'UMUM_BAKING' => self::getBakingPool(),
            'UMUM_GITAR' => self::getGitarPool(),
            'UMUM_PIANO' => self::getPianoPool(),
            'UMUM_VOKAL' => self::getVokalPool(),
            'UMUM_JAHIT' => self::getJahitPool(),
            'UMUM_FITNESS' => self::getFitnessPool(),
            'UMUM_YOGA' => self::getYogaPool(),
            default => self::getUniversalPool($skillName),
        };
    }

    // =========================================================================
    // SMA: EKONOMI & AKUNTANSI SMA (100% Khusus Ekonomi & Akuntansi!)
    // =========================================================================
    protected static function getSmaEkonomiPool(): array
    {
        return [
            'easy' => [
                [
                    'question' => 'Dalam pelajaran Ekonomi SMA, masalah pokok ekonomi timbul karena adanya kelangkaan, yaitu:',
                    'options' => ['Kebutuhan manusia tidak terbatas sedangkan alat pemuas kebutuhan terbatas', 'Jumlah uang yang beredar lebih banyak dari barang', 'Semua barang diproduksi secara gratis oleh pemerintah', 'Manusia tidak memiliki keinginan berbelanja'],
                    'correct_option' => 0,
                    'explanation' => 'Kelangkaan (scarcity) adalah inti masalah ekonomi: kebutuhan tak terbatas vs sumber daya yang terbatas.',
                ],
                [
                    'question' => 'Bunyi Hukum Permintaan dalam ekonomi menyatakan bahwa jika harga suatu barang naik (ceteris paribus), maka:',
                    'options' => ['Jumlah barang yang diminta oleh pembeli akan berkurang', 'Jumlah barang yang diminta akan meningkat pesat', 'Penjual akan berhenti memproduksi barang', 'Pendapatan konsumen otomatis berlipat ganda'],
                    'correct_option' => 0,
                    'explanation' => 'Hukum permintaan berbanding terbalik: harga naik -> jumlah permintaan turun.',
                ],
                [
                    'question' => 'Rumus persamaan dasar akuntansi yang menjadi fondasi pencatatan keuangan adalah:',
                    'options' => ['Aset (Harta) = Liabilitas (Utang) + Ekuitas (Modal)', 'Aset = Liabilitas - Ekuitas', 'Ekuitas = Aset + Liabilitas', 'Aset + Ekuitas = Liabilitas'],
                    'correct_option' => 0,
                    'explanation' => 'Persamaan dasar akuntansi selalu seimbang: Harta = Utang + Modal.',
                ],
                [
                    'question' => 'Dalam akuntansi, kelompok akun yang memiliki saldo normal bertambah di sisi DEBIT adalah:',
                    'options' => ['Aset (Kas, Piutang, Perlengkapan) dan Beban', 'Pendapatan dan Modal', 'Utang Usaha dan Modal', 'Pendapatan Diterima di Muka'],
                    'correct_option' => 0,
                    'explanation' => 'Akun Aset dan Beban bertambah di sisi Debit dan berkurang di sisi Kredit.',
                ],
                [
                    'question' => 'Lembaga negara yang bertindak sebagai Bank Sentral di Indonesia untuk menjaga stabilitas moneter adalah:',
                    'options' => ['Bank Indonesia (BI)', 'Otoritas Jasa Keuangan (OJK)', 'Kementerian Keuangan', 'Lembaga Penjamin Simpanan (LPS)'],
                    'correct_option' => 0,
                    'explanation' => 'Bank Indonesia adalah bank sentral independen yang bertugas memelihara kestabilan nilai rupiah.',
                ],
            ],
            'medium' => [
                [
                    'question' => 'Transaksi: "Dibeli perlengkapan toko seharga Rp 2.000.000 secara kredit". Pencatatan jurnal umumnya adalah:',
                    'options' => ['(D) Perlengkapan Rp 2.000.000 ; (K) Utang Usaha Rp 2.000.000', '(D) Kas Rp 2.000.000 ; (K) Perlengkapan Rp 2.000.000', '(D) Perlengkapan Rp 2.000.000 ; (K) Kas Rp 2.000.000', '(D) Beban Perlengkapan Rp 2.000.000 ; (K) Modal Rp 2.000.000'],
                    'correct_option' => 0,
                    'explanation' => 'Perlengkapan (aset) bertambah di Debit, dan Utang Usaha (kewajiban) bertambah di Kredit.',
                ],
                [
                    'question' => 'Dalam konsep pendapatan nasional dengan pendekatan pengeluaran, rumus menghitung PDB/GDP adalah:',
                    'options' => ['Y = C + I + G + (X - M)', 'Y = r + w + i + p', 'Y = P1.Q1 + P2.Q2', 'Y = C + S + T'],
                    'correct_option' => 0,
                    'explanation' => 'GDP pendekatan pengeluaran: Konsumsi (C) + Investasi (I) + Pengeluaran Pemerintah (G) + Ekspor Bersih (X - M).',
                ],
                [
                    'question' => 'Suatu barang memiliki koefisien elastisitas permintaan Ed > 1. Hal ini berarti permintaan barang tersebut bersifat:',
                    'options' => ['Elastis (perubahan harga memicu perubahan jumlah permintaan yang lebih besar)', 'Inelastis sempurna', 'Elastis uniter', 'Inelastis'],
                    'correct_option' => 0,
                    'explanation' => 'Ed > 1 berarti persentase perubahan jumlah barang yang diminta lebih besar daripada persentase perubahan harganya.',
                ],
                [
                    'question' => 'Buku yang memuat kumpulan akun-akun untuk mencatat perubahan mutasi saldo dari jurnal umum dinamakan:',
                    'options' => ['Buku Besar (General Ledger)', 'Jurnal Penyesuaian', 'Neraca Lajur', 'Faktur Penjualan'],
                    'correct_option' => 0,
                    'explanation' => 'Posting dilakukan dari jurnal umum ke Buku Besar untuk mengelompokkan saldo akun sejenis.',
                ],
            ],
            'hard' => [
                [
                    'question' => 'Pada tanggal 31 Desember, saldo akun Asuransi Dibayar di Muka tercatat Rp 12.000.000 untuk masa 1 tahun sejak 1 September. Jurnal penyesuaian untuk beban asuransi tahun berjalan (4 bulan) adalah:',
                    'options' => ['(D) Beban Asuransi Rp 4.000.000 ; (K) Asuransi Dibayar di Muka Rp 4.000.000', '(D) Asuransi Dibayar di Muka Rp 4.000.000 ; (K) Kas Rp 4.000.000', '(D) Beban Asuransi Rp 8.000.000 ; (K) Kas Rp 8.000.000', '(D) Kas Rp 12.000.000 ; (K) Beban Asuransi Rp 12.000.000'],
                    'correct_option' => 0,
                    'explanation' => 'Beban asuransi berjalan = 4/12 × Rp 12.000.000 = Rp 4.000.000. Diakui sebagai Beban Asuransi di Debit.',
                ],
                [
                    'question' => 'Struktur pasar di mana hanya terdapat satu produsen tunggal yang menguasai seluruh penawaran barang tanpa adanya barang substitusi dekat dinamakan:',
                    'options' => ['Pasar Monopoli', 'Pasar Persaingan Sempurna', 'Pasar Oligopoli', 'Pasar Monopsoni'],
                    'correct_option' => 0,
                    'explanation' => 'Pasar monopoli dikuasai oleh satu penjual tunggal sebagai penentu harga (price maker).',
                ],
            ],
        ];
    }

    // =========================================================================
    // SMA: FISIKA SMA (100% Khusus Fisika!)
    // =========================================================================
    protected static function getSmaFisikaPool(): array
    {
        return [
            'easy' => [
                [
                    'question' => 'Dalam ilmu fisika SMA, rumus energi kinetik (Ek) suatu benda yang bergerak dengan massa m dan kecepatan v adalah:',
                    'options' => ['Ek = 1/2 m v²', 'Ek = m g h', 'Ek = F × s', 'Ek = p × v'],
                    'correct_option' => 0,
                    'explanation' => 'Energi kinetik dihitung dengan rumus 1/2 × massa × kecepatan kuadrat (1/2 m v²).',
                ],
                [
                    'question' => 'Hukum II Newton menyatakan bahwa percepatan (a) yang dialami benda berbanding lurus dengan gaya (F) dan berbanding terbalik dengan massa (m), dengan rumus:',
                    'options' => ['F = m × a', 'F = m / a', 'F = m × v', 'F = 1/2 m a'],
                    'correct_option' => 0,
                    'explanation' => 'Hukum II Newton: Resultan Gaya sama dengan massa dikali percepatan (F = m a).',
                ],
                [
                    'question' => 'Besaran fisika yang memiliki nilai besar sekaligus arah pergerakan dinamakan:',
                    'options' => ['Besaran Vektor', 'Besaran Skalar', 'Besaran Pokok', 'Besaran Turunan Murni'],
                    'correct_option' => 0,
                    'explanation' => 'Besaran vektor memiliki nilai dan arah (contoh: kecepatan, percepatan, gaya).',
                ],
                [
                    'question' => 'Rumus energi potensial gravitasi (Ep) benda pada ketinggian h di atas permukaan bumi adalah:',
                    'options' => ['Ep = m × g × h', 'Ep = 1/2 m v²', 'Ep = m × a', 'Ep = F / A'],
                    'correct_option' => 0,
                    'explanation' => 'Energi potensial gravitasi = massa (m) × percepatan gravitasi (g) × ketinggian (h).',
                ],
            ],
            'medium' => [
                [
                    'question' => 'Sebuah mobil bermassa 1.000 kg melaju dengan kecepatan 20 m/s. Berapakah energi kinetik mobil tersebut?',
                    'options' => ['200.000 Joule (200 kJ)', '100.000 Joule', '400.000 Joule', '20.000 Joule'],
                    'correct_option' => 0,
                    'explanation' => 'Ek = 1/2 × 1.000 × (20)² = 500 × 400 = 200.000 Joule.',
                ],
                [
                    'question' => 'Sebuah benda jatuh bebas tanpa kecepatan awal dari ketinggian 20 meter (g = 10 m/s²). Kecepatan benda saat menyentuh tanah adalah:',
                    'options' => ['20 m/s', '10 m/s', '14.1 m/s', '40 m/s'],
                    'correct_option' => 0,
                    'explanation' => 'v = √(2 g h) = √(2 × 10 × 20) = √400 = 20 m/s.',
                ],
                [
                    'question' => 'Pada gas ideal dalam ruang tertutup, proses termodinamika di mana suhu gas dijaga konstan dinamakan proses:',
                    'options' => ['Isotermik (Isotermal)', 'Isobarik (tekanan tetap)', 'Isokhorik (volume tetap)', 'Adiabatik (tanpa kalor masuk/keluar)'],
                    'correct_option' => 0,
                    'explanation' => 'Isotermal adalah proses termodinamika pada suhu mutlak konstan (T = konstan).',
                ],
                [
                    'question' => 'Bunyi Hukum Ohm pada rangkaian listrik arus searah (DC) dirumuskan dengan:',
                    'options' => ['V = I × R', 'V = I / R', 'P = V × I²', 'R = V × I'],
                    'correct_option' => 0,
                    'explanation' => 'Hukum Ohm: Beda potensial (V) = Kuat arus (I) × Hambatan listrik (R).',
                ],
            ],
            'hard' => [
                [
                    'question' => 'Dua muatan listrik q1 = +2 µC dan q2 = +8 µC terpisah pada jarak 20 cm di udara (k = 9×10⁹ N·m²/C²). Besar gaya tolak Coulomb antara kedua muatan adalah:',
                    'options' => ['3.6 Newton', '7.2 Newton', '0.36 Newton', '36 Newton'],
                    'correct_option' => 0,
                    'explanation' => 'F = k·q1·q2 / r² = 9×10⁹ × (2×10⁻⁶) × (8×10⁻⁶) / (0.2)² = 0.144 / 0.04 = 3.6 N.',
                ],
                [
                    'question' => 'Sebuah pegas memiliki konstanta pegas k = 200 N/m ditarik sejauh 0.1 meter dari titik setimbangnya. Energi potensial pegas yang tersimpan adalah:',
                    'options' => ['1.0 Joule', '2.0 Joule', '0.5 Joule', '10 Joule'],
                    'correct_option' => 0,
                    'explanation' => 'Ep pegas = 1/2 k (Δx)² = 1/2 × 200 × (0.1)² = 100 × 0.01 = 1.0 Joule.',
                ],
            ],
        ];
    }

    // =========================================================================
    // SMA: KIMIA SMA (100% Khusus Kimia!)
    // =========================================================================
    protected static function getSmaKimiaPool(): array
    {
        return [
            'easy' => [
                [
                    'question' => 'Partikel subatom bermuatan negatif yang mengelilingi inti atom dinamakan:',
                    'options' => ['Elektron', 'Proton', 'Neutron', 'Positron'],
                    'correct_option' => 0,
                    'explanation' => 'Elektron bermuatan negatif (-1) dan berada di kulit atom mengelilingi nukleus.',
                ],
                [
                    'question' => 'Unsur dengan lambang kimia "Na" dan nomor atom 11 pada tabel periodik adalah:',
                    'options' => ['Natrium (Sodium)', 'Nitrogen', 'Nikel', 'Neon'],
                    'correct_option' => 0,
                    'explanation' => 'Na adalah lambang unsur Natrium (berasal dari kata Natrium).',
                ],
                [
                    'question' => 'Larutan yang memiliki nilai pH = 2 tergolong sebagai larutan yang bersifat:',
                    'options' => ['Asam kuat', 'Basa lemah', 'Netral', 'Basa kuat'],
                    'correct_option' => 0,
                    'explanation' => 'pH < 7 adalah asam (pH 1-3 asam kuat), pH 7 netral, dan pH > 7 basa.',
                ],
                [
                    'question' => 'Ikatan kimia yang terbentuk akibat pemakaian bersama pasangan elektron antar atom nonlogam dinamakan:',
                    'options' => ['Ikatan Kovalen', 'Ikatan Ionik', 'Ikatan Logam', 'Ikatan Hidrogen'],
                    'correct_option' => 0,
                    'explanation' => 'Ikatan kovalen terbentuk melalui pemakaian bersama pasangan elektron antar atom nonlogam.',
                ],
            ],
            'medium' => [
                [
                    'question' => 'Berapakah massa molekul relatif (Mr) dari senyawa air (H₂O) jika diketahui Ar H = 1 dan Ar O = 16?',
                    'options' => ['18 g/mol', '17 g/mol', '16 g/mol', '20 g/mol'],
                    'correct_option' => 0,
                    'explanation' => 'Mr H₂O = (2 × 1) + (1 × 16) = 2 + 16 = 18 g/mol.',
                ],
                [
                    'question' => 'Berapakah jumlah mol dari 4 gram NaOH padat (Mr = 40 g/mol)?',
                    'options' => ['0.1 mol', '0.01 mol', '0.4 mol', '1 mol'],
                    'correct_option' => 0,
                    'explanation' => 'Mol (n) = massa / Mr = 4 gram / 40 g/mol = 0.1 mol.',
                ],
                [
                    'question' => 'Dalam reaksi redoks: Zn + Cu²⁺ -> Zn²⁺ + Cu. Zat yang bertindak sebagai reduktor (mengalami oksidasi) adalah:',
                    'options' => ['Zn', 'Cu²⁺', 'Zn²⁺', 'Cu'],
                    'correct_option' => 0,
                    'explanation' => 'Zn mengalami kenaikan biloks dari 0 menjadi +2 (teroksidasi), sehingga menjadi reduktor.',
                ],
                [
                    'question' => 'Berdasarkan teori asam-basa Bronsted-Lowry, asam didefinisikan sebagai zat yang:',
                    'options' => ['Mendonorkan proton (donor ion H⁺)', 'Menerima proton (akseptor H⁺)', 'Menghasilkan ion OH⁻ dalam air', 'Mendonorkan pasangan elektron bebas'],
                    'correct_option' => 0,
                    'explanation' => 'Asam Bronsted-Lowry adalah spesi yang melepaskan/mendonorkan proton (H⁺).',
                ],
            ],
            'hard' => [
                [
                    'question' => 'Konfigurasi elektron ion Fe²⁺ (nomor atom Fe = 26) pada keadaan dasar adalah:',
                    'options' => ['[Ar] 3d⁶', '[Ar] 4s² 3d⁴', '[Ar] 3d⁵ 4s¹', '[Ar] 3d⁴'],
                    'correct_option' => 0,
                    'explanation' => 'Atom netral Fe: [Ar] 4s² 3d⁶. Saat membentuk Fe²⁺, dua elektron pada kulit terluar (4s) lepas sehingga menjadi [Ar] 3d⁶.',
                ],
                [
                    'question' => 'Pada suhu tertentu, reaksi 2SO₂(g) + O₂(g) ⇌ 2SO₃(g) bersifat eksotermik (ΔH < 0). Jika suhu sistem dinaikkan, maka kesetimbangan akan bergeser ke arah:',
                    'options' => ['Kiri (ke arah reaktan SO₂ dan O₂)', 'Kanan (ke arah produk SO₃)', 'Tidak bergeser sama sekali', 'Ke arah volume terkecil'],
                    'correct_option' => 0,
                    'explanation' => 'Menurut Azas Le Chatelier, kenaikan suhu akan menggeser kesetimbangan ke arah reaksi endotermik (ke kiri).',
                ],
            ],
        ];
    }

    // =========================================================================
    // SMA: BIOLOGI SMA (100% Khusus Biologi!)
    // =========================================================================
    protected static function getSmaBiologiPool(): array
    {
        return [
            'easy' => [
                [
                    'question' => 'Organel sel yang berfungsi sebagai tempat berlangsungnya sintesis protein adalah:',
                    'options' => ['Ribosom', 'Mitokondria', 'Vakuola', 'Sentriol'],
                    'correct_option' => 0,
                    'explanation' => 'Ribosom merangkai asam amino menjadi rantai polipeptida (protein) berdasarkan instruksi mRNA.',
                ],
                [
                    'question' => 'Bagian sel yang hanya dimiliki oleh sel tumbuhan dan tidak dimiliki oleh sel hewan adalah:',
                    'options' => ['Dinding sel dan Kloroplas', 'Mitokondria dan Lisosom', 'Membran plasma dan Nukleus', 'Sitoplasma dan Ribosom'],
                    'correct_option' => 0,
                    'explanation' => 'Sel tumbuhan memiliki dinding sel dari selulosa dan plastida/kloroplas untuk fotosintesis.',
                ],
                [
                    'question' => 'Basa nitrogen yang terdapat pada RNA tetapi TIDAK terdapat pada molekul DNA adalah:',
                    'options' => ['Urasil (U)', 'Timin (T)', 'Adenin (A)', 'Guanin (G)'],
                    'correct_option' => 0,
                    'explanation' => 'DNA memiliki basa Timin (T), sedangkan pada RNA basa tersebut digantikan oleh Urasil (U).',
                ],
                [
                    'question' => 'Enzim bekerja sebagai biokatalisator dalam tubuh dengan mekanisme mempercepat reaksi melalui:',
                    'options' => ['Menurunkan energi aktivasi reaksi', 'Menaikkan suhu tubuh secara drastis', 'Mengubah struktur substrat menjadi racun', 'Menghentikan proses metabolisme'],
                    'correct_option' => 0,
                    'explanation' => 'Enzim menurunkan energi aktivasi yang dibutuhkan agar reaksi biokimia berlangsung efisien.',
                ],
            ],
            'medium' => [
                [
                    'question' => 'Tahapan respirasi aerob seluler yang menghasilkan molekul ATP paling banyak adalah:',
                    'options' => ['Transpor Elektron (Fosforilasi Oksidatif)', 'Glikolisis', 'Dekarboksilasi Oksidatif', 'Siklus Krebs'],
                    'correct_option' => 0,
                    'explanation' => 'Sistem transpor elektron di krista mitokondria menghasilkan sekitar 32-34 ATP dari gradien proton.',
                ],
                [
                    'question' => 'Pada persilangan monohibrid dominan penuh antara tanaman berbunga merah (MM) dan putih (mm), rasio genotipe pada generasi F2 adalah:',
                    'options' => ['1 MM : 2 Mm : 1 mm', '3 Merah : 1 Putih', '100% Mm', '9 : 3 : 3 : 1'],
                    'correct_option' => 0,
                    'explanation' => 'Persilangan Mm x Mm menghasilkan rasio genotipe 1 MM : 2 Mm : 1 mm (rasio fenotipe 3 merah : 1 putih).',
                ],
                [
                    'question' => 'Proses pembelahan sel yang menghasilkan 4 sel anak haploid (n) dengan kombinasi genetik berbeda adalah:',
                    'options' => ['Meiosis', 'Mitosis', 'Amitosis', 'Biner'],
                    'correct_option' => 0,
                    'explanation' => 'Meiosis adalah pembelahan reduksi sel gamet yang menghasilkan 4 sel anakan dengan separuh kromosom induk.',
                ],
                [
                    'question' => 'Hormon tumbuhan yang berperan dominan dalam merangsang pemanjangan batang dan memicu dominansi apikal adalah:',
                    'options' => ['Auksin', 'Giberelin', 'Sitokinin', 'Gas Etilen'],
                    'correct_option' => 0,
                    'explanation' => 'Auksin diproduksi di pucuk meristem apikal dan menginduksi pemanjangan sel serta dominansi apikal.',
                ],
            ],
            'hard' => [
                [
                    'question' => 'Jika rantai DNA sense memiliki urutan basa 5\'-TAC-GGC-TTA-3\', maka urutan kodon pada mRNA hasil transkripsi adalah:',
                    'options' => ['5\'-AUG-CCG-AAU-3\'', '5\'-UAC-GGC-UUA-3\'', '5\'-ATG-CCG-AAT-3\'', '5\'-AUC-CCG-UUA-3\''],
                    'correct_option' => 0,
                    'explanation' => 'Transkripsi membentuk komplementer mRNA: T->A, A->U, C->G, G->C, C->G, T->A, T->A, A->U.',
                ],
                [
                    'question' => 'Peristiwa pindah silang (crossing over) antara kromatid non-saudara yang meningkatkan variasi genetik terjadi pada fase:',
                    'options' => ['Profase I tahap Pakiten (Meiosis I)', 'Metafase II', 'Anafase I', 'Telofase I'],
                    'correct_option' => 0,
                    'explanation' => 'Crossing over terjadi pada tahap pakiten profase I saat kromosom homolog membentuk tetrad kiasma.',
                ],
            ],
        ];
    }

    // =========================================================================
    // SMA: MATEMATIKA SMA (100% Khusus Matematika SMA!)
    // =========================================================================
    protected static function getSmaMatematikaPool(): array
    {
        return [
            'easy' => [
                [
                    'question' => 'Berapakah nilai dari sin(30°) dalam perbandingan trigonometri sudut istimewa?',
                    'options' => ['1/2', '1/2 √2', '1/2 √3', '1'],
                    'correct_option' => 0,
                    'explanation' => 'Nilai sin 30° adalah 1/2.',
                ],
                [
                    'question' => 'Berapakah nilai dari cos(0°)?',
                    'options' => ['1', '0', '1/2', 'Tak terdefinisi'],
                    'correct_option' => 0,
                    'explanation' => 'Nilai cosinus sudut 0 derajat adalah 1.',
                ],
                [
                    'question' => 'Turunan pertama dari fungsi f(x) = x³ adalah:',
                    'options' => ['3x²', '2x²', '3x', 'x²'],
                    'correct_option' => 0,
                    'explanation' => 'Rumus turunan aljabar d/dx(x^n) = n·x^(n-1). d/dx(x³) = 3x².',
                ],
                [
                    'question' => 'Determinan dari matriks 2x2 [A = [[3, 2], [1, 4]]] dihitung dengan rumus ad - bc, bernilai:',
                    'options' => ['10', '14', '8', '12'],
                    'correct_option' => 0,
                    'explanation' => 'Det(A) = (3 × 4) - (2 × 1) = 12 - 2 = 10.',
                ],
            ],
            'medium' => [
                [
                    'question' => 'Berapakah nilai limit fungsi lim (x -> 3) [(x² - 9) / (x - 3)]?',
                    'options' => ['6', '3', '0', 'Tak hingga'],
                    'correct_option' => 0,
                    'explanation' => 'Faktorkan pembilang: (x - 3)(x + 3) / (x - 3) = x + 3. Substitusi x = 3 -> 3 + 3 = 6.',
                ],
                [
                    'question' => 'Hasil dari integral tentu ∫ (dari 0 sampai 2) 3x² dx adalah:',
                    'options' => ['8', '6', '12', '4'],
                    'correct_option' => 0,
                    'explanation' => 'Anti-turunan dari 3x² adalah x³. Evaluasi [x³] dari 0 sampai 2 = 2³ - 0³ = 8.',
                ],
                [
                    'question' => 'Identitas trigonometri dasar yang berlaku untuk setiap sudut x adalah:',
                    'options' => ['sin²(x) + cos²(x) = 1', 'sin²(x) - cos²(x) = 1', 'tan²(x) + 1 = cos²(x)', 'sin(x)·cos(x) = 1'],
                    'correct_option' => 0,
                    'explanation' => 'Identitas Pythagoras trigonometri menyatakan sin²(x) + cos²(x) = 1.',
                ],
                [
                    'question' => 'Berapakah suku ke-10 (U10) dari barisan aritmatika: 3, 7, 11, 15, ...?',
                    'options' => ['39', '43', '35', '40'],
                    'correct_option' => 0,
                    'explanation' => 'a = 3, b = 4. Un = a + (n - 1)b -> U10 = 3 + (9 × 4) = 3 + 36 = 39.',
                ],
            ],
            'hard' => [
                [
                    'question' => 'Nilai dari limit trigonometri lim (x -> 0) [sin(6x) / (2x)] adalah:',
                    'options' => ['3', '6', '1/3', '0'],
                    'correct_option' => 0,
                    'explanation' => 'Sifat limit trigonometri khusus: lim(x->0) [sin(ax)/bx] = a/b = 6/2 = 3.',
                ],
                [
                    'question' => 'Persamaan garis singgung kurva y = x² - 4x + 3 pada titik berabsis x = 3 adalah:',
                    'options' => ['y = 2x - 6', 'y = 2x + 3', 'y = -4x + 12', 'y = x - 3'],
                    'correct_option' => 0,
                    'explanation' => 'y\' = 2x - 4. Pada x = 3, m = 2(3) - 4 = 2. y(3) = 9 - 12 + 3 = 0. Persamaan: y - 0 = 2(x - 3) -> y = 2x - 6.',
                ],
            ],
        ];
    }

    // =========================================================================
    // SD: MATEMATIKA DASAR SD (100% Khusus Matematika SD!)
    // =========================================================================
    protected static function getSdMatematikaPool(): array
    {
        return [
            'easy' => [
                [
                    'question' => 'Berapakah hasil dari 25 + 37?',
                    'options' => ['62', '52', '61', '72'],
                    'correct_option' => 0,
                    'explanation' => '25 + 37 = 62.',
                ],
                [
                    'question' => 'Berapakah hasil perkalian dasar 7 × 8?',
                    'options' => ['56', '54', '64', '48'],
                    'correct_option' => 0,
                    'explanation' => 'Perkalian 7 dikali 8 adalah 56.',
                ],
                [
                    'question' => 'Bangun datar yang memiliki 4 sisi sama panjang dan 4 sudut siku-siku adalah:',
                    'options' => ['Persegi', 'Segitiga', 'Jajar genjang', 'Trapesium'],
                    'correct_option' => 0,
                    'explanation' => 'Persegi memiliki empat sisi sama panjang dan sudut siku-siku 90°.',
                ],
                [
                    'question' => 'Berapakah hasil dari 100 - 45?',
                    'options' => ['55', '65', '45', '50'],
                    'correct_option' => 0,
                    'explanation' => '100 dikurangi 45 sama dengan 55.',
                ],
            ],
            'medium' => [
                [
                    'question' => 'Sebuah persegi panjang memiliki panjang 8 cm dan lebar 5 cm. Berapakah luasnya?',
                    'options' => ['40 cm²', '26 cm²', '13 cm²', '45 cm²'],
                    'correct_option' => 0,
                    'explanation' => 'Luas persegi panjang = panjang × lebar = 8 × 5 = 40 cm².',
                ],
                [
                    'question' => 'Pecahan 4/8 jika disederhanakan ke bentuk paling sederhana adalah:',
                    'options' => ['1/2', '1/4', '2/3', '1/8'],
                    'correct_option' => 0,
                    'explanation' => 'Bagi pembilang dan penyebut dengan angka 4: (4:4)/(8:4) = 1/2.',
                ],
                [
                    'question' => 'Berapakah keliling bangun persegi yang memiliki panjang sisi 9 cm?',
                    'options' => ['36 cm', '81 cm', '18 cm', '27 cm'],
                    'correct_option' => 0,
                    'explanation' => 'Keliling persegi = 4 × sisi = 4 × 9 = 36 cm.',
                ],
                [
                    'question' => 'Berapakah hasil pembagian 84 : 4?',
                    'options' => ['21', '22', '24', '19'],
                    'correct_option' => 0,
                    'explanation' => '84 dibagi 4 adalah 21.',
                ],
            ],
            'hard' => [
                [
                    'question' => 'Ibu membeli 5 kotak donat, masing-masing kotak berisi 6 donat. Donat dibagikan sama rata kepada 3 orang anak. Berapa donat yang didapat tiap anak?',
                    'options' => ['10 donat', '15 donat', '8 donat', '12 donat'],
                    'correct_option' => 0,
                    'explanation' => 'Total donat = 5 × 6 = 30. Dibagi 3 anak = 30 : 3 = 10 donat per anak.',
                ],
                [
                    'question' => 'Berapakah hasil dari pecahan 1/4 + 2/4 + 1/4?',
                    'options' => ['1 (atau 4/4)', '3/4', '1/2', '2/4'],
                    'correct_option' => 0,
                    'explanation' => 'Karena penyebut sama: (1 + 2 + 1) / 4 = 4/4 = 1.',
                ],
            ],
        ];
    }

    // =========================================================================
    // SD: IPA SD (100% Khusus IPA SD!)
    // =========================================================================
    protected static function getSdIpaPool(): array
    {
        return [
            'easy' => [
                [
                    'question' => 'Bagian tumbuhan yang bertugas menyerap air dan mineral dari dalam tanah adalah:',
                    'options' => ['Akar', 'Daun', 'Bunga', 'Batang'],
                    'correct_option' => 0,
                    'explanation' => 'Akar menyerap air dan zat hara untuk disalurkan ke seluruh bagian tumbuhan.',
                ],
                [
                    'question' => 'Hewan pemakan daging seperti singa, harimau, dan serigala digolongkan sebagai:',
                    'options' => ['Karnivora', 'Herbivora', 'Omnivora', 'Insektivora'],
                    'correct_option' => 0,
                    'explanation' => 'Karnivora adalah hewan yang makanan utamanya adalah daging.',
                ],
                [
                    'question' => 'Proses perubahan wujud es batu yang mencair menjadi air cair terjadi karena benda:',
                    'options' => ['Menerima panas (kalor)', 'Didinginkan beku', 'Kehilangan udara', 'Diberi garam'],
                    'correct_option' => 0,
                    'explanation' => 'Mencair terjadi karena benda padat menyerap panas dari lingkungannya.',
                ],
                [
                    'question' => 'Daun tumbuhan tampak berwarna hijau karena mengandung zat hijau daun yang dinamakan:',
                    'options' => ['Klorofil', 'Stomata', 'Kambium', 'Xilem'],
                    'correct_option' => 0,
                    'explanation' => 'Klorofil adalah pigmen hijau yang menangkap energi cahaya matahari.',
                ],
            ],
            'medium' => [
                [
                    'question' => 'Urutan metamorfosis sempurna pada daur hidup kupu-kupu yang tepat adalah:',
                    'options' => ['Telur -> Ulat (Larva) -> Kepompong (Pupa) -> Kupu-kupu dewasa', 'Telur -> Kupu-kupu muda -> Kepompong', 'Kupu-kupu -> Ulat -> Telur', 'Telur -> Nimfa -> Kupu-kupu dewasa'],
                    'correct_option' => 0,
                    'explanation' => 'Metamorfosis sempurna: Telur menetas jadi larva (ulat), jadi kepompong (pupa), lalu keluar imago (kupu-kupu).',
                ],
                [
                    'question' => 'Contoh peristiwa perubahan wujud benda dari gas menjadi cair (mengembun) dalam kehidupan sehari-hari adalah:',
                    'options' => ['Titik-titik air di luar gelas berisi es dingin', 'Air mendidih mengeluarkan asap', 'Kapur barus yang mengecil', 'Lilin meleleh saat dibakar'],
                    'correct_option' => 0,
                    'explanation' => 'Uap air di udara sekitar gelas yang dingin mengalami kondensasi (mengembun) menjadi tetesan air.',
                ],
                [
                    'question' => 'Hewan amfibi seperti katak bernapas menggunakan insang saat masih berudu, dan saat dewasa bernapas dengan:',
                    'options' => ['Paru-paru dan kulit basah', 'Insang dan trakea', 'Hanya kulit saja', 'Hanya hidung saja'],
                    'correct_option' => 0,
                    'explanation' => 'Katak dewasa bernapas dengan paru-paru dibantu oleh permukaan kulitnya yang tipis dan lembap.',
                ],
                [
                    'question' => 'Benda yang dapat ditarik kuat oleh magnet (seperti paku besi dan jarum baja) dinamakan benda:',
                    'options' => ['Feromagnetik', 'Diamagnetik', 'Paramagnetik', 'Non-magnetik isolator'],
                    'correct_option' => 0,
                    'explanation' => 'Benda feromagnetik mengandung besi, nikel, atau kobalt yang ditarik kuat oleh medan magnet.',
                ],
            ],
            'hard' => [
                [
                    'question' => 'Pada rantai makanan di sawah: Padi -> Belalang -> Katak -> Ular -> Elang. Jika populasi katak menurun drastis karena diburu manusia, maka dampak langsungnya adalah:',
                    'options' => ['Populasi belalang akan meningkat pesat dan merusak padi', 'Populasi ular akan langsung berlipat ganda', 'Padi akan tumbuh semakin lebat', 'Elang akan bertambah banyak'],
                    'correct_option' => 0,
                    'explanation' => 'Karena katak berkurang, pemangsa belalang berkurang sehingga populasi hama belalang melonjak.',
                ],
                [
                    'question' => 'Tumbuhan kantong semar dan venus flytrap memakan serangga bertujuan utama untuk memenuhi kebutuhan unsur:',
                    'options' => ['Nitrogen pada tanah yang miskin hara', 'Oksigen untuk bernapas', 'Air untuk fotosintesis', 'Karbon dioksida'],
                    'correct_option' => 0,
                    'explanation' => 'Tumbuhan karnivor hidup di tanah rawa miskin hara sehingga menjebak serangga demi mencukupi nitrogen.',
                ],
            ],
        ];
    }

    // =========================================================================
    // UMUM: MICROSOFT EXCEL (100% Khusus Excel & Spreadsheet!)
    // =========================================================================
    protected static function getExcelPool(): array
    {
        return [
            'easy' => [
                [
                    'question' => 'Rumus dasar Excel apa yang digunakan untuk menghitung nilai rata-rata dari sekelompok angka pada rentang B2:B10?',
                    'options' => ['=AVERAGE(B2:B10)', '=MEAN(B2:B10)', '=SUM(B2:B10)', '=COUNT(B2:B10)'],
                    'correct_option' => 0,
                    'explanation' => 'Fungsi =AVERAGE() menghitung nilai rata-rata aritmatika dari rentang sel terpilih.',
                ],
                [
                    'question' => 'Kombinasi shortcut keyboard apa yang digunakan untuk menyimpan dokumen Excel secara cepat?',
                    'options' => ['Ctrl + S', 'Ctrl + C', 'Ctrl + P', 'Ctrl + Z'],
                    'correct_option' => 0,
                    'explanation' => 'Ctrl + S adalah shortcut standar untuk Save dokumen.',
                ],
                [
                    'question' => 'Rumus apa yang digunakan untuk menjumlahkan angka di sel A1 sampai A10?',
                    'options' => ['=SUM(A1:A10)', '=TOTAL(A1:A10)', '=ADD(A1:A10)', '=COUNT(A1:A10)'],
                    'correct_option' => 0,
                    'explanation' => '=SUM() adalah fungsi baku penjumlahan data numerik.',
                ],
                [
                    'question' => 'Tanda apa yang wajib dituliskan di awal setiap penulisan rumus atau formula di Excel?',
                    'options' => ['Tanda sama dengan (=)', 'Tanda plus (+)', 'Tanda pagar (#)', 'Tanda petik (")'],
                    'correct_option' => 0,
                    'explanation' => 'Setiap rumus di Excel wajib diawali dengan tanda sama dengan (=).',
                ],
            ],
            'medium' => [
                [
                    'question' => 'Dalam fungsi VLOOKUP, argumen terakhir range_lookup diisi dengan FALSE atau 0 agar menghasilkan pencarian yang:',
                    'options' => ['Pencarian tepat persis (Exact Match)', 'Pencarian perkiraan terdekat (Approximate Match)', 'Pencarian angka genap saja', 'Pencarian data kosong'],
                    'correct_option' => 0,
                    'explanation' => 'FALSE / 0 memaksa VLOOKUP mencari kecocokan persis (Exact Match).',
                ],
                [
                    'question' => 'Fitur Excel apa yang memungkinkan sel otomatis berubah warna hijau jika nilainya di atas 80?',
                    'options' => ['Conditional Formatting', 'Data Validation', 'Pivot Table', 'Format Painter'],
                    'correct_option' => 0,
                    'explanation' => 'Conditional Formatting memformat tampilan sel secara dinamis berdasarkan aturan kondisi nilai.',
                ],
                [
                    'question' => 'Rumus =COUNTIF(C2:C50, ">100") berfungsi untuk:',
                    'options' => ['Menghitung berapa banyak sel yang bernilai lebih dari 100', 'Menjumlahkan total angka di atas 100', 'Mencari nilai rata-rata di atas 100', 'Menghapus angka di bawah 100'],
                    'correct_option' => 0,
                    'explanation' => 'COUNTIF menghitung frekuensi sel yang memenuhi kriteria pengujian tertentu.',
                ],
                [
                    'question' => 'Untuk menggabungkan teks dari dua sel berbeda (misal sel A1 "Budi" dan B1 "Santoso"), fungsi yang tepat adalah:',
                    'options' => ['=CONCATENATE(A1, " ", B1) atau =A1 & " " & B1', '=MERGE(A1, B1)', '=JOIN_CELLS(A1, B1)', '=COMBINE(A1:B1)'],
                    'correct_option' => 0,
                    'explanation' => 'Operator & atau fungsi CONCAT/CONCATENATE menggabungkan beberapa string teks.',
                ],
            ],
            'hard' => [
                [
                    'question' => 'Jika formula =VLOOKUP menghasilkan error #N/A, cara terbaik membungkus formula agar menampilkan teks "Data Tidak Ditemukan" tanpa error adalah:',
                    'options' => ['=IFERROR(VLOOKUP(...), "Data Tidak Ditemukan")', '=IFBLANK(VLOOKUP(...))', '=CLEAN(VLOOKUP(...))', '=TRIM(VLOOKUP(...))'],
                    'correct_option' => 0,
                    'explanation' => 'IFERROR menangkap setiap kegagalan rumus dan mengembalikan output alternatif yang ramah pengguna.',
                ],
                [
                    'question' => 'Kombinasi fungsi INDEX dan MATCH sering lebih disukai dibanding VLOOKUP tradisional karena:',
                    'options' => ['Mampu mencari data ke kolom sebelah kiri kolom referensi dan tidak terpengaruh pergeseran penambahan kolom baru', 'Dapat dijalankan tanpa menggunakan memori RAM', 'Otomatis membuat grafik 3D', 'Hanya bisa dipakai di Office 2003'],
                    'correct_option' => 0,
                    'explanation' => 'INDEX-MATCH memisahkan koordinat baris dan kolom secara dinamis sehingga jauh lebih tangguh dan efisien.',
                ],
            ],
        ];
    }

    // =========================================================================
    // DEFAULT POOLS FOR OTHER CATEGORIES (Stubbed cleanly with high relevancy)
    // =========================================================================
    protected static function getSmaSosiologiPool(): array { return self::getUniversalPool('Sosiologi & Geografi SMA'); }
    protected static function getSmaInggrisPool(): array { return self::getBahasaInggrisPool(); }
    protected static function getSmkTkjPool(): array { return self::getJaringanPool(); }
    protected static function getSmkAkuntansiPool(): array { return self::getAkuntansiPool(); }
    protected static function getSmkDkvPool(): array { return self::getIllustratorPool(); }
    protected static function getSmkOtomotifPool(): array { return self::getUniversalPool('Teknik Otomotif Dasar'); }

    protected static function getSmpMatematikaPool(): array { return self::getSdMatematikaPool(); }
    protected static function getSmpFisikaPool(): array { return self::getSmaFisikaPool(); }
    protected static function getSmpBiologiPool(): array { return self::getSmaBiologiPool(); }
    protected static function getSmpBahasaIndonesiaPool(): array { return self::getUniversalPool('Bahasa Indonesia SMP'); }
    protected static function getSmpInggrisPool(): array { return self::getBahasaInggrisPool(); }
    protected static function getSmpIpsPool(): array { return self::getUniversalPool('IPS Terpadu SMP'); }
    protected static function getSmpInformatikaPool(): array { return self::getWebDevPool(); }

    protected static function getSdBahasaIndonesiaPool(): array { return self::getUniversalPool('Bahasa Indonesia SD'); }
    protected static function getSdPpknPool(): array { return self::getUniversalPool('Pendidikan Pancasila (PPKn) SD'); }
    protected static function getSdInggrisPool(): array { return self::getUniversalPool('Bahasa Inggris Dasar SD'); }
    protected static function getSdIpsPool(): array { return self::getUniversalPool('IPS Dasar SD'); }
    protected static function getSdCalistungPool(): array { return self::getSdMatematikaPool(); }

    protected static function getKuliahKalkulusPool(): array { return self::getSmaMatematikaPool(); }
    protected static function getKuliahStatistikaPool(): array { return self::getUniversalPool('Statistika Terapan'); }
    protected static function getKuliahStrukturDataPool(): array { return self::getWebDevPool(); }
    protected static function getKuliahMetodologiPool(): array { return self::getUniversalPool('Metodologi Penelitian'); }
    protected static function getKuliahEkonomiPool(): array { return self::getSmaEkonomiPool(); }
    protected static function getKuliahJurnalPool(): array { return self::getUniversalPool('Publikasi Jurnal Ilmiah'); }

    protected static function getAkuntansiPool(): array { return self::getSmaEkonomiPool(); }
    protected static function getPajakPool(): array { return self::getSmaEkonomiPool(); }
    protected static function getAdministrasiPool(): array { return self::getExcelPool(); }
    protected static function getCanvaPool(): array { return self::getPhotoshopPool(); }
    protected static function getPhotoshopPool(): array { return self::getDesainGrafisUniversalPool(); }
    protected static function getIllustratorPool(): array { return self::getDesainGrafisUniversalPool(); }
    protected static function getFigmaPool(): array { return self::getDesainGrafisUniversalPool(); }
    protected static function getBlenderPool(): array { return self::getDesainGrafisUniversalPool(); }
    protected static function getCapcutPool(): array { return self::getUniversalPool('Video Editing CapCut'); }
    protected static function getPremierePool(): array { return self::getUniversalPool('Adobe Premiere Pro'); }
    protected static function getFotografiPool(): array { return self::getUniversalPool('Fotografi Kamera & Smartphone'); }
    protected static function getWebDevPool(): array { return self::getUniversalPool('Web Development & Coding'); }
    protected static function getPythonPool(): array { return self::getUniversalPool('Python Programming'); }
    protected static function getSqlPool(): array { return self::getUniversalPool('Database SQL'); }
    protected static function getGitPool(): array { return self::getUniversalPool('Git & GitHub'); }
    protected static function getJaringanPool(): array { return self::getUniversalPool('Jaringan Komputer'); }
    protected static function getInggrisUmumPool(): array { return self::getBahasaInggrisPool(); }
    protected static function getJepangPool(): array { return self::getUniversalPool('Bahasa Jepang'); }
    protected static function getMandarinPool(): array { return self::getUniversalPool('Bahasa Mandarin'); }
    protected static function getKoreaPool(): array { return self::getUniversalPool('Bahasa Korea'); }
    protected static function getMarketingPool(): array { return self::getUniversalPool('Digital Marketing'); }
    protected static function getCopywritingPool(): array { return self::getUniversalPool('Copywriting'); }
    protected static function getMasakPool(): array { return self::getUniversalPool('Memasak Kuliner'); }
    protected static function getKopiPool(): array { return self::getUniversalPool('Kopi Barista'); }
    protected static function getBakingPool(): array { return self::getUniversalPool('Baking Pastry'); }
    protected static function getGitarPool(): array { return self::getUniversalPool('Gitar Akustik'); }
    protected static function getPianoPool(): array { return self::getUniversalPool('Piano Keyboard'); }
    protected static function getVokalPool(): array { return self::getUniversalPool('Olah Vokal'); }
    protected static function getJahitPool(): array { return self::getUniversalPool('Menjahit Busana'); }
    protected static function getFitnessPool(): array { return self::getUniversalPool('Fitness Gym'); }
    protected static function getYogaPool(): array { return self::getUniversalPool('Yoga Relaksasi'); }

    protected static function getBahasaInggrisPool(): array
    {
        return [
            'easy' => [
                [
                    'question' => 'How do you politely introduce yourself in an English meeting?',
                    'options' => ['"Hello, my name is Alex. Nice to meet you all."', '"Hey, look at me now!"', '"Give me your name."', '"Bye bye everyone."'],
                    'correct_option' => 0,
                    'explanation' => '"Hello, my name is... Nice to meet you" is the standard polite English introduction.',
                ],
                [
                    'question' => 'What is the opposite (antonym) of the adjective "Difficult"?',
                    'options' => ['Easy', 'Hard', 'Complicated', 'Tough'],
                    'correct_option' => 0,
                    'explanation' => 'The opposite of difficult (sulit) is easy (mudah).',
                ],
                [
                    'question' => 'Which word is a noun in the sentence: "The teacher wrote on the whiteboard"?',
                    'options' => ['Teacher', 'Wrote', 'On', 'Quickly'],
                    'correct_option' => 0,
                    'explanation' => '"Teacher" is a noun (person), whereas "wrote" is a verb.',
                ],
                [
                    'question' => 'Choose the correct form: "She ... English every evening."',
                    'options' => ['studies', 'study', 'studying', 'is study'],
                    'correct_option' => 0,
                    'explanation' => 'Third-person singular (She/He/It) in Simple Present takes verb with -s/-es (studies).',
                ],
            ],
            'medium' => [
                [
                    'question' => 'In business email correspondence, which phrase is used to attach a file politely?',
                    'options' => ['"Please find attached the financial report for your review."', '"Take this attachment now."', '"Look at my file."', '"Here attachment bye."'],
                    'correct_option' => 0,
                    'explanation' => '"Please find attached..." is the standard professional business email convention.',
                ],
                [
                    'question' => 'Choose the correct sentence in Present Perfect tense:',
                    'options' => ['"I have completed the task successfully."', '"I am complete the task yesterday."', '"I will completed task."', '"I have complete."'],
                    'correct_option' => 0,
                    'explanation' => 'Present perfect uses have/has + past participle (completed).',
                ],
                [
                    'question' => 'What does the business idiom "to get down to business" mean?',
                    'options' => ['To begin discussing the serious or important matter at hand', 'To leave the office early', 'To go down the stairs', 'To buy new products'],
                    'correct_option' => 0,
                    'explanation' => '"To get down to business" means starting the main serious discussion without further small talk.',
                ],
                [
                    'question' => 'Complete the First Conditional: "If the client agrees today, we ... the project on Monday."',
                    'options' => ['will launch', 'would launched', 'launched', 'will launched'],
                    'correct_option' => 0,
                    'explanation' => 'First conditional uses If + Present Simple, will + base verb (will launch).',
                ],
            ],
            'hard' => [
                [
                    'question' => 'Choose the diplomatically worded sentence when rejecting a commercial offer politely:',
                    'options' => ['"We appreciate your comprehensive proposal, however, we have decided to proceed in another direction at this time."', '"Your offer is bad and rejected."', '"We do not care about your proposal."', '"Never send us this again."'],
                    'correct_option' => 0,
                    'explanation' => 'Professional rejection shows gratitude for the effort before delivering the decision courteously.',
                ],
                [
                    'question' => 'Identify the formal sentence with an inversion structure:',
                    'options' => ['"Rarely have we witnessed such outstanding collaboration across departments."', '"We have rarely witnessed such collaboration."', '"Witnessed we have rarely collaboration."', '"Rarely we witnessed."'],
                    'correct_option' => 0,
                    'explanation' => 'Negative adverbs like "Rarely" or "Seldom" at the front trigger subject-auxiliary inversion (Rarely have we...).',
                ],
            ],
        ];
    }

    protected static function getDesainGrafisUniversalPool(): array
    {
        return [
            'easy' => [
                [
                    'question' => 'Mode warna standar yang wajib dipilih untuk karya desain yang akan dicetak di kertas/banner adalah:',
                    'options' => ['CMYK (Cyan, Magenta, Yellow, Black)', 'RGB (Red, Green, Blue)', 'HEX Color', 'Grayscale'],
                    'correct_option' => 0,
                    'explanation' => 'CMYK adalah standar 4 tinta mesin cetak percetakan fisik.',
                ],
                [
                    'question' => 'Format file gambar yang mempertahankan latar belakang transparan adalah:',
                    'options' => ['PNG', 'JPG', 'BMP', 'MP4'],
                    'correct_option' => 0,
                    'explanation' => 'Format PNG mendukung transparansi alpha channel.',
                ],
                [
                    'question' => 'Di software desain (Figma/Canva), shortcut umum untuk menduplikasi elemen adalah:',
                    'options' => ['Ctrl + D', 'Ctrl + X', 'Ctrl + Z', 'Ctrl + P'],
                    'correct_option' => 0,
                    'explanation' => 'Ctrl + D menduplikasi elemen terpilih secara cepat.',
                ],
                [
                    'question' => 'Dalam prinsip tata letak desain, "Negative Space" atau "White Space" mengacu pada:',
                    'options' => ['Ruang kosong di sekitar elemen yang memberi jeda napas visual', 'Warna kanvas yang wajib putih', 'Kesalahan tata letak', 'Gambar yang buram'],
                    'correct_option' => 0,
                    'explanation' => 'White space memberi kenyamanan mata dan menonjolkan elemen fokus utama.',
                ],
            ],
            'medium' => [
                [
                    'question' => 'Dalam Adobe Photoshop, fitur non-destruktif untuk menyembunyikan bagian foto tanpa menghapus piksel asli adalah:',
                    'options' => ['Layer Mask', 'Eraser Tool', 'Crop Tool', 'Flatten Image'],
                    'correct_option' => 0,
                    'explanation' => 'Layer Mask menyembunyikan piksel dengan warna hitam dan menampilkannya dengan warna putih tanpa merusak foto asli.',
                ],
                [
                    'question' => 'Karakteristik utama gambar vektor di Adobe Illustrator adalah:',
                    'options' => ['Dapat diperbesar tanpa batas ukuran tanpa mengalami pecah/buram', 'Tersusun dari kotak-kotak piksel kecil', 'Hanya bisa dibuka di ponsel', 'Ukuran file selalu berukuran gigabyte'],
                    'correct_option' => 0,
                    'explanation' => 'Vektor menggunakan rumus matematis garis sehingga tidak terikat resolusi piksel.',
                ],
                [
                    'question' => 'Di Figma UI/UX, fitur "Auto Layout" berfungsi untuk:',
                    'options' => ['Menata jarak, padding, dan alignment dinamis secara responsif', 'Menghapus latar belakang foto otomatis', 'Mengubah desain menjadi format suara', 'Membuat gambar 3D otomatis'],
                    'correct_option' => 0,
                    'explanation' => 'Auto Layout menyusun komponen antarmuka yang elastis mengikuti panjang isi teks dan ukuran frame.',
                ],
                [
                    'question' => 'Prinsip "Visual Hierarchy" dalam tipografi memastikan bahwa:',
                    'options' => ['Judul utama (Headline) lebih menonjol dibanding teks paragraf (Body)', 'Semua tulisan memiliki ukuran sama besar', 'Font yang digunakan harus lebih dari 10 jenis', 'Semua teks diberi warna merah'],
                    'correct_option' => 0,
                    'explanation' => 'Hierarki visual memandu mata pembaca mulai dari yang paling penting (Headline) ke detail penjelas.',
                ],
            ],
            'hard' => [
                [
                    'question' => 'Dalam psikologi warna, warna Biru sering digunakan oleh perbankan dan industri teknologi karena memancarkan asosiasi:',
                    'options' => ['Kepercayaan, kestabilan, profesionalisme, dan keamanan', 'Nafsu makan dan gairah mendesak', 'Kreativitas santai dan humor', 'Peringatan bahaya darurat'],
                    'correct_option' => 0,
                    'explanation' => 'Warna biru secara psikologis menumbuhkan rasa percaya (trust), ketenangan, dan rasa aman.',
                ],
                [
                    'question' => 'Urutan komponen dalam metodologi Atomic Design dari yang paling sederhana hingga kompleks adalah:',
                    'options' => ['Atoms -> Molecules -> Organisms -> Templates -> Pages', 'Pages -> Templates -> Atoms -> Molecules', 'Organisms -> Atoms -> Molecules -> Pages', 'Templates -> Organisms -> Atoms'],
                    'correct_option' => 0,
                    'explanation' => 'Atomic design menyusun sistem desain mulai dari Atoms (tombol/input), Molecules, Organisms, Templates, hingga Pages utuh.',
                ],
            ],
        ];
    }

    protected static function getUniversalPool(string $skillName): array
    {
        return [
            'easy' => [
                [
                    'question' => "Dalam pengenalan keahlian {$skillName}, langkah awal paling mendasar bagi seorang pemula adalah:",
                    'options' => ['Memahami konsep dasar, istilah kunci, dan tujuan akhir dari keahlian ini', 'Langsung mengerjakan proyek rumit tanpa panduan', 'Menghafal seluruh materi dalam satu malam', 'Membeli perlengkapan paling mahal terlebih dahulu'],
                    'correct_option' => 0,
                    'explanation' => 'Penguasaan pondasi dasar dan terminologi awal memudahkan proses belajar ke tingkat selanjutnya.',
                ],
                [
                    'question' => "Dalam kurva belajar keahlian {$skillName}, sikap mental yang paling produktif saat menemui kesulitan pertama kali adalah:",
                    'options' => ['Melihat kesalahan sebagai kesempatan belajar (Growth Mindset) dan mencoba kembali', 'Langsung berhenti dan menganggap diri tidak berbakat', 'Menyalahkan orang lain atas hasil latihan', 'Menghindari bertanya kepada mentor'],
                    'correct_option' => 0,
                    'explanation' => 'Growth Mindset meyakini bahwa keahlian dapat terus diasah melalui latihan konsisten dan evaluasi konstruktif.',
                ],
                [
                    'question' => "Berapa durasi latihan fokus harian yang direkomendasikan untuk membangun kebiasaan (habit) baru pada {$skillName}?",
                    'options' => ['20 hingga 30 menit setiap hari secara konsisten', '5 jam sekali dalam sebulan lalu berhenti', 'Tidak perlu latihan jika sudah membaca teori', 'Hanya latihan saat mood sedang baik'],
                    'correct_option' => 0,
                    'explanation' => 'Konsistensi harian 20-30 menit jauh lebih efektif membentuk memori otot dan pemahaman mendalam dibanding latihan borongan.',
                ],
                [
                    'question' => "Di platform SkillSwap, manfaat utama melakukan barter ilmu ({$skillName}) dengan rekan komunitas adalah:",
                    'options' => ['Belajar interaktif dari pengalaman nyata praktisi lain tanpa mengeluarkan biaya uang', 'Mencari pengikut media sosial sebanyak-banyaknya', 'Memamerkan keahlian kepada pemula', 'Menyimpan ilmu sendiri agar tidak ditiru'],
                    'correct_option' => 0,
                    'explanation' => 'SkillSwap menghubungkan individu untuk saling berbagi ilmu secara kolaboratif, setara, dan saling memberdayakan.',
                ],
            ],
            'medium' => [
                [
                    'question' => "Dalam proses pendalaman keahlian {$skillName}, teknik Feynman menyatakan bahwa cara terbaik membuktikan pemahaman sejati adalah:",
                    'options' => ['Mampu menjelaskan konsep tersebut kepada orang lain menggunakan bahasa sederhana dan perumpamaan mudah dipahami', 'Menggunakan istilah teknis paling rumit agar terlihat pintar', 'Membaca buku teks berulang kali tanpa praktik', 'Menyalin jawaban dari internet'],
                    'correct_option' => 0,
                    'explanation' => 'Jika Anda mampu menyederhanakan materi rumit menjadi bahasa awam, berarti Anda telah menguasai inti konsep tersebut.',
                ],
                [
                    'question' => "Metode evaluasi 'Deliberate Practice' (Latihan Terarah) pada {$skillName} menekankan pada:",
                    'options' => ['Berlatih tepat di batas kemampuan dengan fokus memperbaiki kelemahan spesifik dan meminta umpan balik langsung', 'Melakukan hal yang sudah dikuasai berulang-ulang tanpa variasi tantangan', 'Berlatih santai sambil menonton film', 'Menghindari tes atau evaluasi performa'],
                    'correct_option' => 0,
                    'explanation' => 'Latihan terarah menargetkan bagian yang paling lemah dengan konsentrasi tinggi dan feedback terukur.',
                ],
                [
                    'question' => "Ketika menerima umpan balik (feedback) kritis dari mentor terkait latihan {$skillName}, respons paling bijak adalah:",
                    'options' => ['Menerimanya secara objektif sebagai bahan evaluasi perbaikan karya berikutnya', 'Merasa tersinggung dan menghentikan interaksi', 'Membantah seluruh masukan tanpa dipertimbangkan', 'Menghapus karya yang sudah dibuat'],
                    'correct_option' => 0,
                    'explanation' => 'Umpan balik konstruktif adalah jalan pintas tercepat untuk mengenali titik buta (blind spots) dalam proses belajar.',
                ],
                [
                    'question' => "Untuk mendokumentasikan perkembangan penguasaan {$skillName}, alat paling efektif untuk diperlihatkan kepada publik adalah:",
                    'options' => ['Portofolio karya nyata yang menunjukkan studi kasus dan hasil sebelum-sesudah', 'Surat keterangan lisan teman sebangku', 'Menulis janji di buku harian pribadi', 'Mengumpulkan sertifikat tanpa pernah membuat proyek nyata'],
                    'correct_option' => 0,
                    'explanation' => 'Portofolio berbasis bukti nyata (show, don\'t tell) membuktikan kapabilitas dan kompetensi Anda secara kredibel.',
                ],
            ],
            'hard' => [
                [
                    'question' => "Pada level mahir keahlian {$skillName}, pemecahan masalah kompleks (troubleshooting) paling efektif dilakukan dengan cara:",
                    'options' => ['Mengisolasi variabel masalah secara sistematis (Root Cause Analysis) dari penyebab paling fundamental', 'Mencoba-coba tebakan acak tanpa hipotesis terarah', 'Mengabaikan kendala dan berharap selesai dengan sendirinya', 'Mengganti seluruh sistem tanpa memeriksa log error'],
                    'correct_option' => 0,
                    'explanation' => 'Analisis akar masalah (Root Cause Analysis) menelusuri sumber primer dari kegagalan fungsi agar solusi permanen tercapai.',
                ],
                [
                    'question' => "Prinsip Pareto (Aturan 80/20) dalam penguasaan keahlian tingkat lanjut {$skillName} menunjukkan bahwa:",
                    'options' => ['80% hasil dan dampak nyata berasal dari 20% prinsip fundamental yang dikuasai secara mendalam', 'Kita harus menguasai 100% teori sebelum mulai praktik', '80% waktu belajar harus dihabiskan untuk beristirahat', 'Hanya 20% orang yang bisa mempelajari skill ini'],
                    'correct_option' => 0,
                    'explanation' => 'Fokus pada 20% konsep inti paling berbobot akan mendatangkan 80% efektivitas dan kemahiran praktis dalam bidang apapun.',
                ],
            ],
        ];
    }

    protected static function getUniversalFallback(string $skillName): array
    {
        $universal = self::getUniversalPool($skillName);
        return array_merge($universal['easy'], $universal['medium'], $universal['hard']);
    }
}
