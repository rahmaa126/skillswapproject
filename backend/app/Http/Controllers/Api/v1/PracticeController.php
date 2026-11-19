<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\BattleQuestion;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class PracticeController extends Controller
{
    /**
     * Fetch 8 interactive questions for a given skill (Duolingo style).
     */
    public function getQuestions(Request $request): JsonResponse
    {
        $skillId = $request->query('skill_id');
        $skillName = $request->query('skill_name');

        $cleanSkillName = $skillName ?: 'Pengembangan Keahlian';
        $skill = null;
        $dbQuestions = collect();

        // 1. Ambil pertanyaan dari database BattleQuestion jika tersedia (dengan try-catch fail-safe)
        try {
            if ($skillId) {
                $skill = Skill::find($skillId);
                if ($skill && ! $skillName) {
                    $cleanSkillName = $skill->name;
                }
            }

            if (! $skill && $skillName) {
                $skill = Skill::where('name', 'like', "%{$skillName}%")->first();
                if ($skill && ! $cleanSkillName) {
                    $cleanSkillName = $skill->name;
                }
            }

            if ($skill) {
                $dbQuestions = BattleQuestion::where('skill_id', $skill->id)
                    ->where('status', 'approved')
                    ->inRandomOrder()
                    ->limit(8)
                    ->get();
            }

            if ($dbQuestions->count() < 8 && $cleanSkillName) {
                $extraDb = BattleQuestion::whereHas('skill', function ($q) use ($cleanSkillName) {
                    $q->where('name', 'like', "%{$cleanSkillName}%");
                })
                    ->where('status', 'approved')
                    ->whereNotIn('id', $dbQuestions->pluck('id'))
                    ->inRandomOrder()
                    ->limit(8 - $dbQuestions->count())
                    ->get();

                $dbQuestions = $dbQuestions->merge($extraDb);
            }
        } catch (\Throwable $e) {
            Log::warning('PracticeController DB lookup skipped: '.$e->getMessage());
        }

        // Format pertanyaan DB dengan filter bahasa agar tidak tercampur
        $lowerSkill = strtolower($cleanSkillName);
        $isEnglishTarget = str_contains($lowerSkill, 'inggris') || str_contains($lowerSkill, 'english') || str_contains($lowerSkill, 'toefl') || str_contains($lowerSkill, 'ielts') || str_contains($lowerSkill, 'percakapan') || str_contains($lowerSkill, 'conversation') || str_contains($lowerSkill, 'speaking');
        $isJapaneseTarget = str_contains($lowerSkill, 'jepang') || str_contains($lowerSkill, 'japan') || str_contains($lowerSkill, 'nihon') || str_contains($lowerSkill, 'jlpt') || str_contains($lowerSkill, 'keigo') || str_contains($lowerSkill, 'kanji') || str_contains($lowerSkill, 'kaiwa');

        $formatted = collect($dbQuestions->map(function ($q) {
            return [
                'id' => $q->id,
                'question' => $q->question,
                'options' => is_array($q->options) ? array_values($q->options) : (json_decode($q->options, true) ?: []),
                'correct_option' => (int) $q->correct_option,
                'explanation' => $q->explanation ?: 'Jawaban ini tepat berdasarkan prinsip utama topik terkait.',
                'points' => $q->points ?: 15,
                'difficulty' => $q->difficulty ?: 'medium',
            ];
        })->filter(function ($item) use ($isEnglishTarget, $isJapaneseTarget) {
            if (count($item['options']) < 4) {
                return false;
            }
            // Cegah soal Jepang masuk ke skill bahasa Inggris
            if ($isEnglishTarget) {
                $qText = strtolower($item['question'].' '.implode(' ', $item['options']));
                if (str_contains($qText, 'jepang') || str_contains($qText, 'keigo') || str_contains($qText, 'kenjougo') || str_contains($qText, 'sonkeigo')) {
                    return false;
                }
            }
            // Cegah soal Inggris murni masuk ke skill bahasa Jepang
            if ($isJapaneseTarget) {
                $qText = strtolower($item['question'].' '.implode(' ', $item['options']));
                if (str_contains($qText, 'present perfect') || str_contains($qText, 'gerund') || str_contains($qText, 'hit the nail')) {
                    return false;
                }
            }

            return true;
        })->values()->all());

        // 2. Jika soal kurang dari 8, lengkapi dengan bank soal kurasi cerdas
        if ($formatted->count() < 8) {
            $needed = 8 - $formatted->count();
            $generated = $this->generateSkillQuestions($cleanSkillName, $needed);
            $formatted = $formatted->concat($generated)->values();
        }

        return response()->json([
            'status' => 'success',
            'skill' => [
                'id' => $skill?->id,
                'name' => $cleanSkillName,
                'total_questions' => $formatted->count(),
                'target_xp' => 120,
            ],
            'questions' => $formatted->take(8),
        ]);
    }

    /**
     * Claim XP after finishing the Duolingo-style practice session.
     */
    public function claimXp(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user() ?: Auth::user();

        if (! $user) {
            // Fallback for mobile guest test if auth session not active
            try {
                $user = User::first();
            } catch (\Throwable $e) {
                $user = null;
            }
        }

        $validated = $request->validate([
            'skill_id' => 'nullable|integer',
            'skill_name' => 'nullable|string',
            'correct_count' => 'required|integer|min:0',
            'total_questions' => 'required|integer|min:1',
            'earned_xp' => 'required|integer|min:0',
        ]);

        $earnedXp = (int) $validated['earned_xp'];
        $skillName = $validated['skill_name'] ?? 'Keahlian';

        if ($user) {
            try {
                $user->addXp($earnedXp, 'battle_win', 'practice', $validated['skill_id'] ?? null);
            } catch (\Throwable $e) {
                $user->increment('xp', $earnedXp);
            }
            $user->refresh();

            $currentXpInLevel = $user->xp % 300;
            $progressPercent = min(100, (int) round(($currentXpInLevel / 300) * 100));
            $calculatedLevel = max(1, (int) floor($user->xp / 300) + 1);

            return response()->json([
                'status' => 'success',
                'message' => "Selamat! Berhasil mengklaim +{$earnedXp} XP untuk latihan {$skillName}!",
                'data' => [
                    'earned_xp' => $earnedXp,
                    'new_xp' => $user->xp,
                    'new_level' => $calculatedLevel,
                    'xp_in_level' => $currentXpInLevel,
                    'progress_percent' => $progressPercent,
                    'xp_remaining' => 300 - $currentXpInLevel,
                    'accuracy_percent' => (int) round(($validated['correct_count'] / $validated['total_questions']) * 100),
                ],
            ]);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Pengguna tidak terautentikasi.',
        ], 401);
    }

    /**
     * Bank soal cerdas & kontekstual berdasarkan nama topik keahlian.
     */
    protected function generateSkillQuestions(string $skillName, int $count = 8): array
    {
        $lower = strtolower($skillName);

        // Kategori 1: Desain & UI/UX (Figma, Canva, Desain Grafis)
        if (str_contains($lower, 'figma') || str_contains($lower, 'desain') || str_contains($lower, 'ui') || str_contains($lower, 'ux')) {
            $pool = [
                [
                    'question' => "Dalam perancangan antarmuka {$skillName}, apa fungsi utama dari konsep 'Auto Layout'?",
                    'options' => [
                        'Membuat tata letak komponen adaptif dan responsif otomatis terhadap isi konten',
                        'Mengubah warna gambar secara acak sesuai palet warna sistem',
                        'Mengompres ukuran file vektor agar lebih ringan diunduh',
                        'Menghubungkan frame halaman secara langsung ke server hosting',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Auto Layout memungkinkan bingkai (frame) menyesuaikan ukuran dan jarak antar elemen secara otomatis ketika konten di dalamnya bertambah atau berkurang.',
                ],
                [
                    'question' => 'Prinsip hierarki visual mana yang paling krusial untuk memandu mata pengguna ke tombol tindakan utama (Call-to-Action)?',
                    'options' => [
                        'Kontras warna yang kuat, ukuran lebih dominan, dan ruang negatif (whitespace)',
                        'Memberikan teks sepanjang mungkin agar informasi sangat detail',
                        'Menggunakan animasi kedip berulang tanpa henti',
                        'Menempatkan tombol persis di sudut tersembunyi layar',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Kontras tinggi, skala ukuran terukur, dan whitespace yang cukup membuat elemen penting langsung dikenali tanpa distraksi visual.',
                ],
                [
                    'question' => 'Format warna apa yang wajib dipilih saat mengekspor karya visual digital untuk layar gadget?',
                    'options' => [
                        'RGB (Red, Green, Blue)',
                        'CMYK (Cyan, Magenta, Yellow, Black)',
                        'Pantone Spot Color',
                        'Grayscale 1-Bit',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Layar perangkat digital memancarkan cahaya berbasis RGB, sedangkan CMYK ditujukan untuk media cetak tinta fisik.',
                ],
                [
                    'question' => "Apa manfaat utama menerapkan 'Design System' dan komponen Master (Reusable Component)?",
                    'options' => [
                        'Menjaga konsistensi antarmuka produk dan mempercepat alur kerja kolaborasi tim',
                        'Menghilangkan kebutuhan programmer dalam membuat kode aplikasi',
                        'Membatasi desainer agar tidak bisa mencoba ide warna baru',
                        'Membuat ukuran file desain menjadi 0 kilobyte',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Komponen yang dapat digunakan kembali memastikan seluruh tombol, input, dan tipografi tetap konsisten serta mudah diperbarui secara serentak.',
                ],
                [
                    'question' => 'Saat membuat antarmuka ramah aksesibilitas (WCAG), rasio kontras minimum antara teks dan latar belakang idealnya adalah:',
                    'options' => [
                        'Minimal 4.5:1 untuk teks normal agar terbaca dengan nyaman',
                        '1:1 agar warna menyatu lembut dengan latar belakang',
                        '100:1 dengan hanya menggunakan warna putih hitam mutlak',
                        'Tidak ada standar, bebas bergantung pada preferensi artistik',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Standar WCAG Level AA merekomendasikan rasio kontras minimal 4.5:1 untuk teks biasa demi kenyamanan pembaca dengan berbagai kondisi penglihatan.',
                ],
                [
                    'question' => "Dalam alur UI/UX, apa perbedaan mendasar antara 'Wireframe' dan 'High-Fidelity Prototype'?",
                    'options' => [
                        'Wireframe fokus pada struktur & layout dasar, prototype menyajikan visual akhir dan interaksi nyata',
                        'Wireframe adalah produk yang sudah dipublikasikan ke Play Store',
                        'Prototype tidak memiliki warna sama sekali sedangkan wireframe sangat berwarna',
                        'Wireframe hanya digambar oleh manajer proyek tanpa melibatkan desainer',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Wireframe adalah kerangka garis struktural sederhana, sedangkan high-fidelity prototype menyimulasikan pengalaman produk sesungguhnya.',
                ],
                [
                    'question' => "Apa yang dimaksud dengan 'Micro-interactions' pada aplikasi modern?",
                    'options' => [
                        'Animasi atau respons visual kecil saat pengguna berinteraksi (misal: tombol ditekan, status centang)',
                        'Percakapan singkat antar pengguna di ruang obrolan',
                        'Ukuran font yang sangat kecil di bagian footer disclaimer',
                        'Proses kompilasi kode di balik layar server',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Micro-interaction memberikan umpan balik langsung yang intuitif dan memuaskan saat pengguna memicu suatu aksi di aplikasi.',
                ],
                [
                    'question' => "Kaidah 'Fitts Law' dalam desain interaksi UX menyatakan bahwa:",
                    'options' => [
                        'Waktu untuk mencapai target berbanding lurus dengan jarak dan berbanding terbalik dengan ukuran target',
                        'Semakin banyak pilihan tombol, pengguna akan semakin cepat memutuskan',
                        'Warna biru selalu menghasilkan konversi penjualan tertinggi',
                        'Pengguna membaca halaman web dari bawah ke atas secara melingkar',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Semakin besar ukuran target sentuh dan semakin dekat posisinya dari jangkauan ibu jari, semakin cepat dan mudah target tersebut diklik pengguna.',
                ],
            ];
        }
        // Kategori 2: Komunikasi & Public Speaking / Negosiasi
        elseif (str_contains($lower, 'speaking') || str_contains($lower, 'negosiasi') || str_contains($lower, 'komunikasi') || str_contains($lower, 'bicara') || str_contains($lower, 'presentasi')) {
            $pool = [
                [
                    'question' => "Dalam presentasi {$skillName}, strategi apa yang paling efektif untuk membuka 30 detik pertama agar audiens langsung terpikat?",
                    'options' => [
                        'Memulai dengan cerita ringkas yang relevan, pertanyaan retoris tajam, atau fakta mengejutkan',
                        'Membacakan seluruh daftar riwayat hidup dan gelar pembicara kata demi kata',
                        'Meminta maaf terlebih dahulu karena slide materi belum sempurna',
                        'Langsung membagikan dokumen setebal 50 halaman ke meja audiens',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Hook awal (cerita, data mengejutkan, atau pertanyaan reflektif) langsung membangkitkan rasa ingin tahu audiens secara emosional.',
                ],
                [
                    'question' => "Teknik 'BATNA' dalam negosiasi profesional merupakan singkatan dari:",
                    'options' => [
                        'Best Alternative to a Negotiated Agreement (Pilihan terbaik jika kesepakatan tidak tercapai)',
                        'Basic Action Technique for Normal Agreement',
                        'Budget Allocation Total Net Assets',
                        'Business Agreement Towards National Achievement',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'BATNA adalah kekuatan tawar utama seorang negosiator yang menentukan batas bawah keputusan sebelum menerima suatu tawaran.',
                ],
                [
                    'question' => "Bagaimana cara terbaik mengatasi 'Filler Words' berlebihan (seperti: 'ehm', 'anu', 'kayak') saat berbicara di depan umum?",
                    'options' => [
                        'Ganti dengan jeda hening sejenak (pause) selama 1-2 detik sambil menarik napas tenang',
                        'Berbicara secepat mungkin agar kata pengisi tidak terdengar jelas',
                        'Selalu menghafal seluruh teks pidato dari awal sampai akhir tanpa jeda',
                        'Menghindari kontak mata dengan seluruh peserta seminar',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Jeda hening (pause) menunjukkan kendali diri yang matang, memberi waktu berpikir, dan memberikan ruang bagi audiens mencerna materi.',
                ],
                [
                    'question' => "Dalam pendekatan 'Principled Negotiation' (Harvard Negotiation Project), fokus utama negosiator harus diarahkan pada:",
                    'options' => [
                        'Kepentingan bersama (Interests), bukan sekadar posisi kaku masing-masing pihak (Positions)',
                        'Menekan lawan hingga mereka tidak mendapatkan keuntungan apa pun',
                        'Menolak segala bentuk kompromi sejak menit pertama pertemuan',
                        'Mengutamakan emosi pribadi demi mempertahankan gengsi',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Menyelami kepentingan di balik posisi memungkinkan terciptanya solusi integratif (win-win solution) yang berkelanjutan.',
                ],
                [
                    'question' => 'Komponen non-verbal apa yang paling kuat memancarkan rasa percaya diri dan ketulusan saat presentasi?',
                    'options' => [
                        'Kontak mata hangat yang terdistribusi ke audiens dan postur tubuh tegak terbuka',
                        'Tangan dimasukkan ke dalam saku celana sepanjang presentasi',
                        'Membelakangi penonton dan terus menatap layar proyektor',
                        'Berdiri mematung di satu sudut podium tanpa gestur tubuh',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Kontak mata yang tulus dan postur terbuka menjembatani koneksi batin antara pembicara dan pendengar.',
                ],
                [
                    'question' => 'Ketika audiens mengajukan pertanyaan kritis atau bernada menyerang, sikap terbaik seorang pembicara adalah:',
                    'options' => [
                        'Dengarkan secara aktif hingga tuntas, apresiasi pertanyaannya, lalu jawab berbasis data objektif',
                        'Memotong pertanyaan di tengah kalimat agar tidak memalukan',
                        'Menyerang balik karakter penanya dengan nada sarkastis',
                        'Mengabaikan penanya dan langsung beralih ke peserta lain',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Mendengarkan aktif dan merespons secara tenang memperlihatkan kedewasaan emosional serta penguasaan materi yang tinggi.',
                ],
                [
                    'question' => "Struktur presentasi klasik 'Problem - Agitation - Solution' (PAS) bertujuan untuk:",
                    'options' => [
                        'Membangun empati terhadap masalah yang dihadapi audiens sebelum menawarkan solusi solutif',
                        'Menakut-nakuti audiens agar merasa cemas berkepanjangan tanpa arah',
                        'Memperpanjang durasi presentasi agar jadwal seminar terpenuhi',
                        'Mengalihkan pembicaraan dari topik utama yang sebenarnya',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'PAS memperjelas urgensi masalah nyata dan menempatkan solusi Anda sebagai jawaban paling logis dan relevan bagi audiens.',
                ],
                [
                    'question' => "Teknik vokal 'Infleksi' (Voice Inflection) mengacu pada:",
                    'options' => [
                        'Variasi nada tinggi-rendah suara untuk menekankan kata penting dan menjaga dinamika pembicaraan',
                        'Berteriak dengan volume maksimal sepanjang sesi berlangsung',
                        'Berbisik tanpa menggunakan mikrofon ruangan',
                        'Berbicara dengan intonasi datar tanpa ekspresi (monotone)',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Variasi intonasi dan penekanan suku kata membuat suara terdengar hidup, berkarakter, dan tidak membuat audiens mengantuk.',
                ],
            ];
        }
        // Kategori 3A: Bahasa Jepang (Japanese Language, JLPT, Kaiwa, Keigo)
        elseif (str_contains($lower, 'jepang') || str_contains($lower, 'japan') || str_contains($lower, 'nihon') || str_contains($lower, 'jlpt') || str_contains($lower, 'keigo') || str_contains($lower, 'kanji') || str_contains($lower, 'kaiwa')) {
            $pool = [
                [
                    'question' => 'Dalam konteks bahasa Jepang profesional (Keigo), bentuk bahasa yang digunakan untuk merendahkan tindakan diri sendiri dengan hormat disebut:',
                    'options' => [
                        'Kenjougo (謙譲語 - Bahasa Merendah)',
                        'Sonkeigo (尊敬語 - Bahasa Menghormati Lawan)',
                        'Teineigo (丁寧語 - Bahasa Sopan Biasa)',
                        'Tameguchi (タメ口 - Bahasa Kasual)',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Kenjougo dipakai saat berbicara tentang tindakan diri sendiri atau pihak internal di hadapan klien/atasan demi meninggikan posisi lawan bicara.',
                ],
                [
                    'question' => 'Dalam tata bahasa Jepang, perbedaan mendasar antara partikel は (wa) dan が (ga) adalah:',
                    'options' => [
                        'は (wa) menandai topik pembicaraan umum, sedangkan が (ga) menandai subjek spesifik atau fokus informasi baru',
                        'は (wa) hanya digunakan untuk benda mati, sedangkan が (ga) untuk makhluk hidup',
                        'が (ga) diletakkan di akhir kalimat sebagai penanda tanya',
                        'Tidak ada perbedaan sama sekali, keduanya bisa saling menggantikan bebas kapan saja',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Partikel は (wa) mengangkat topik utama yang sudah diketahui bersama, sedangkan が (ga) menekankan subjek pembawa informasi baru yang krusial.',
                ],
                [
                    'question' => 'Dalam etika dunia kerja Jepang, salam apa yang paling tepat diucapkan bawahan kepada atasan/senior saat selesai bekerja?',
                    'options' => [
                        "'Otsukaresama desu' (お疲れ様です)",
                        "'Gokurousama desu' (ご苦労様です)",
                        "'Sayounara' (さようなら)",
                        "'Oyasuminasai' (お休みなさい)",
                    ],
                    'correct_option' => 0,
                    'explanation' => "'Otsukaresama desu' digunakan untuk rekan kerja atau atasan. Sebaliknya, 'Gokurousama desu' hanya boleh diucapkan oleh atasan kepada bawahan.",
                ],
                [
                    'question' => 'Fungsi utama dari konjugasi kata kerja bentuk Te (て形 - Te-form) dalam bahasa Jepang adalah:',
                    'options' => [
                        'Menghubungkan dua atau lebih aktivitas yang terjadi berurutan serta membuat permohonan sopan (~te kudasai)',
                        'Mengubah kata kerja menjadi bentuk lampau mutlak tanpa kata bantu',
                        'Menyatakan penolakan tegas terhadap tawaran lawan bicara',
                        'Hanya dipakai untuk menanyakan waktu dan tempat',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Bentuk Te berfungsi sebagai jembatan sintaksis untuk merangkai aktivitas beruntun, menyatakan kondisi sedang berlangsung (~te iru), dan permohonan sopan (~te kudasai).',
                ],
                [
                    'question' => "Kata 'Sumimasen' (すみません) dalam keseharian masyarakat Jepang memiliki multifungsi, yaitu:",
                    'options' => [
                        'Bisa berarti permisi, meminta maaf atas kesalahan kecil, sekaligus berterima kasih atas bantuan yang merepotkan pihak lain',
                        'Hanya boleh diucapkan di kantor pengadilan hukum resmi',
                        'Merupakan umpatan kasar yang tabu diucapkan di ruang publik',
                        'Hanya berarti selamat pagi untuk kerabat dekat',
                    ],
                    'correct_option' => 0,
                    'explanation' => "'Sumimasen' mencerminkan budaya kesantunan Jepang yang menghargai repotnya orang lain, sehingga bermakna permisi, maaf, maupun ungkapan terima kasih yang tulus.",
                ],
                [
                    'question' => "Konsep komunikasi 'Aizuchi' (相槌) dalam percakapan bahasa Jepang merujuk pada:",
                    'options' => [
                        "Respon vokal atau anggukan berkala (misal: 'Hai', 'Sou desu ne', 'Naruhodo') untuk menandakan kita aktif mendengarkan pembicara",
                        'Memotong pembicaraan lawan bicara sebelum kalimat selesai',
                        'Berbicara sambil menghindari kontak mata sama sekali',
                        'Menghafal naskah sebelum berbicara dengan penutur asli',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Aizuchi adalah tanda kesantunan esensial dalam bahasa Jepang agar pembicara merasa dihargai dan yakin bahwa pesannya sedang dicerna dengan baik.',
                ],
                [
                    'question' => 'Perbedaan nuansa antara partikel penutup kalimat ね (ne) dan よ (yo) adalah:',
                    'options' => [
                        'ね (ne) digunakan untuk meminta persetujuan/konfirmasi bersama, sedangkan よ (yo) untuk memberi tahu informasi baru yang belum diketahui lawan bicara',
                        'よ (yo) selalu bermakna kemarahan dan tantangan',
                        'ね (ne) hanya boleh diucapkan oleh anak-anak',
                        'Keduanya hanya dipakai dalam penulisan surat kabar formal',
                    ],
                    'correct_option' => 0,
                    'explanation' => "Partikel ね (ne) berfungsi layaknya 'bukan/kan?' (mencari kesepakatan), sedangkan よ (yo) berfungsi menegaskan informasi baru ('lho/nih!').",
                ],
                [
                    'question' => 'Kapan sistem penulisan Katakana (カタカナ) paling utama digunakan dalam bahasa Jepang?',
                    'options' => [
                        'Menulis kata-kata serapan dari bahasa asing, nama orang/tempat luar negeri, onomatopoeia, dan penekanan khusus',
                        'Menulis seluruh partikel tata bahasa asli Jepang',
                        'Menggantikan seluruh huruf Kanji tanpa terkecuali',
                        'Hanya digunakan khusus untuk menulis dokumen rahasia militer kuno',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Katakana dikhususkan untuk kosakata serapan (gairaigo) seperti konpyuuta (komputer), nama negara asing, serta penegasan visual kata.',
                ],
            ];
        }
        // Kategori 3B: Bahasa Inggris (English Language, Business English, Conversation, Grammar, TOEFL/IELTS)
        elseif (str_contains($lower, 'inggris') || str_contains($lower, 'english') || str_contains($lower, 'grammar') || str_contains($lower, 'toefl') || str_contains($lower, 'ielts') || str_contains($lower, 'conversation') || str_contains($lower, 'percakapan') || str_contains($lower, 'speaking')) {
            $pool = [
                [
                    'question' => 'Pilihlah kalimat dengan struktur tata bahasa baku paling tepat untuk konteks korespondensi email profesional:',
                    'options' => [
                        "'I look forward to hearing from you at your earliest convenience.'",
                        "'I wait you send me message quickly as soon.'",
                        "'Looking forward hear you soon very fast.'",
                        "'I am expect your reply letter right now.'",
                    ],
                    'correct_option' => 0,
                    'explanation' => "Frasa 'I look forward to hearing...' adalah standar kesopanan resmi internasional yang menggunakan gerund (-ing) setelah preposisi 'to'.",
                ],
                [
                    'question' => 'Dalam percakapan bisnis, frasa mana yang paling elegan untuk menyampaikan ketidaksetujuan secara sopan (polite disagreement)?',
                    'options' => [
                        "'I see your point, however, have we considered this perspective...'",
                        "'You are completely wrong about this idea.'",
                        "'That makes no sense at all in our company.'",
                        "'I refuse to listen to that suggestion.'",
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Menghargai argumen lawan sebelum mengemukakan perspektif berbeda adalah etika diplomasi bahasa yang sangat dianjurkan.',
                ],
                [
                    'question' => "Kapan penggunaan 'Present Perfect Tense' (have/has + V3) paling tepat diaplikasikan?",
                    'options' => [
                        'Menyatakan peristiwa masa lampau yang efek atau relevansinya masih berlangsung hingga saat ini',
                        'Menyatakan rencana yang pasti dilakukan tepat 5 tahun mendatang',
                        'Menjelaskan peristiwa sejarah yang telah selesai berabad-abad lalu dengan tahun spesifik',
                        'Menjelaskan rutinitas sehari-hari setiap pagi',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Present perfect menghubungkan masa lalu dengan kondisi saat ini tanpa perlu menyebutkan waktu spesifik terjadinya kejadian.',
                ],
                [
                    'question' => "Istilah 'False Friends' dalam pembelajaran bahasa Inggris merujuk pada:",
                    'options' => [
                        'Kata dalam bahasa asing yang bunyinya mirip dengan bahasa ibu namun memiliki arti yang jauh berbeda',
                        'Rekan belajar yang tidak mau diajak berlatih berbicara',
                        'Aplikasi kamus digital yang terjemahannya tidak akurat',
                        'Idiom kuno yang sudah tidak digunakan masyarakat asli',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'False Friends (cognates palsu) sering memicu kesalahpahaman karena bentuk kata menyerupai kata lokal tetapi maknanya bertolak belakang.',
                ],
                [
                    'question' => 'Manakah pilihan kata penghubung (connector) yang menyatakan hubungan sebab-akibat formal dalam laporan bisnis?',
                    'options' => [
                        "'Consequently' (Oleh karena itu)",
                        "'Nevertheless' (Meskipun demikian)",
                        "'On the contrary' (Sebaliknya)",
                        "'Furthermore' (Selain itu)",
                    ],
                    'correct_option' => 0,
                    'explanation' => "'Consequently' dan 'Therefore' menandai kesimpulan logis yang diakibatkan oleh pernyataan sebelumnya.",
                ],
                [
                    'question' => "Metode 'Shadowing' dalam mengasah kefasihan berbicara (fluency) bahasa Inggris dilakukan dengan cara:",
                    'options' => [
                        'Mendengarkan penutur asli dan langsung menirukan intonasi serta ucapannya secara bersamaan',
                        'Menghafal 50 kata per hari tanpa pernah mendengarkan suaranya',
                        'Membaca teks di dalam hati dengan mata tertutup',
                        'Merekam suara sendiri tanpa pernah mendengarkan referensi standar',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Shadowing melatih memori otot bibir dan otak dalam memproduksi ritme serta intonasi bicara alami layaknya penutur asli.',
                ],
                [
                    'question' => 'Dalam rapat kerja internasional, ketika Anda ingin meminta rekan mengulang penjelasannya tanpa terkesan menyinggung, kalimat mana yang paling tepat?',
                    'options' => [
                        "'Could you please elaborate on that last point?'",
                        "'What did you say? Say it again!'",
                        "'Your voice was unclear, repeat now.'",
                        "'I do not care about that, explain again.'",
                    ],
                    'correct_option' => 0,
                    'explanation' => "Kalimat 'Could you please elaborate on that last point?' atau 'Pardon me, could you clarify that?' menunjukkan sikap profesional dan santun dalam forum kerja resmi.",
                ],
                [
                    'question' => "Makna dari ungkapan idiomatik bahasa Inggris 'Hit the nail on the head' adalah:",
                    'options' => [
                        'Menyatakan sesuatu secara tepat sasaran dan akurat',
                        'Mengalami cedera saat bekerja di lapangan',
                        'Gagal menyelesaikan target pekerjaan tepat waktu',
                        'Membuat keributan di ruang rapat',
                    ],
                    'correct_option' => 0,
                    'explanation' => "'Hit the nail on the head' menggambarkan seseorang yang merumuskan atau menganalisis suatu permasalahan persis pada inti persoalannya.",
                ],
            ];
        }
        // Kategori 3C: Bahasa / Linguistik Umum (Jika kata kunci hanya mengandung 'bahasa' tanpa spesifik Inggris atau Jepang)
        elseif (str_contains($lower, 'bahasa') || str_contains($lower, 'language') || str_contains($lower, 'linguistik') || str_contains($lower, 'polyglot')) {
            $pool = [
                [
                    'question' => 'Dalam pembelajaran bahasa kedua (Second Language Acquisition), apa yang dimaksud dengan hipotesis Comprehensible Input (Stephen Krashen)?',
                    'options' => [
                        'Belajar paling efektif saat menerima materi bahasa yang sedikit di atas tingkat pemahaman saat ini (i+1) dalam konteks alami',
                        'Menghafal kamus tebal secara alfabetis tanpa konteks kalimat',
                        'Hanya mempelajari tata bahasa formal tanpa pernah membaca atau mendengarkan percakapan',
                        'Menghindari percakapan dengan penutur asli',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Comprehensible Input menekankan bahwa pemerolehan bahasa terjadi secara bawah sadar saat kita memahami pesan yang bermakna dalam konteks yang tepat.',
                ],
                [
                    'question' => "Metode 'Spaced Repetition System' (SRS) dalam penguasaan kosakata bahasa baru bekerja dengan cara:",
                    'options' => [
                        'Mengulang peninjauan kata dengan interval waktu yang semakin renggang tepat sebelum kata tersebut terlupakan',
                        'Mengulang kata yang sama sebanyak 100 kali dalam satu menit',
                        'Menghafal kosakata baru hanya satu kali setahun',
                        'Membaca kamus dari halaman belakang ke depan',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'SRS memanfaatkan kurva lupa (forgetting curve) untuk memperkuat retensi memori jangka panjang secara efisien.',
                ],
                [
                    'question' => "Dalam berkomunikasi dengan bahasa asing, teknik 'Circumlocution' dilakukan saat Anda:",
                    'options' => [
                        'Mendeskripsikan makna atau karakteristik suatu benda/konsep ketika lupa kata spesifiknya',
                        'Menghentikan percakapan seketika karena malu',
                        'Menggunakan bahasa isyarat kasar kepada lawan bicara',
                        'Berbicara dalam bahasa ibu dengan nada berteriak',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Circumlocution adalah strategi komunikasi penting agar alur pembicaraan tidak terputus saat terjadi keterbatasan kosakata.',
                ],
                [
                    'question' => "Konsep 'Chunking' dalam mempercepat kefasihan berbicara bahasa asing adalah:",
                    'options' => [
                        'Mempelajari dan menghafal kelompok kata atau frasa umum yang lazim berpasangan (kolokasi), bukan kata per kata',
                        'Memotong kalimat menjadi huruf-huruf terpisah',
                        'Hanya mempelajari kata kerja tanpa kata benda',
                        'Berbicara dengan jeda yang sangat panjang di setiap suku kata',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Menghafal dalam bentuk frasa (chunks) membuat otak memproses kalimat lebih cepat dan alami layaknya penutur asli.',
                ],
                [
                    'question' => 'Apa perbedaan antara kefasihan (Fluency) dan ketepatan (Accuracy) dalam berbahasa?',
                    'options' => [
                        'Fluency adalah kelancaran menyampaikan ide tanpa hambatan berarti, sedangkan Accuracy adalah ketepatan tata bahasa dan pilihan kata',
                        'Fluency hanya berlaku untuk bahasa tertulis, sedangkan Accuracy untuk bahasa lisan',
                        'Fluency berarti berbicara sangat keras, sedangkan Accuracy berarti berbisik',
                        'Keduanya adalah istilah yang sama persis tanpa perbedaan arti',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Komunikator handal menyeimbangkan fluency (kelancaran alur berpikir) dan accuracy (kebenaran struktur bahasa) sesuai konteks percakapan.',
                ],
                [
                    'question' => "Fenomena 'L1 Interference' (Interferensi Bahasa Pertama) terjadi ketika:",
                    'options' => [
                        'Pola struktur atau tata bunyi bahasa ibu secara tidak sadar terbawa dan memengaruhi penggunaan bahasa kedua',
                        'Seseorang benar-benar melupakan bahasa ibunya setelah belajar bahasa asing',
                        'Koneksi internet terputus saat melakukan panggilan daring',
                        'Seseorang menolak mempelajari bahasa selain bahasa kelahirannya',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Interferensi bahasa ibu sering menghasilkan kesalahan transfer struktur (misal: penataan kata terbalik atau terjemahan harfiah).',
                ],
                [
                    'question' => "Teknik 'Immersion' dalam pembelajaran bahasa asing dilakukan dengan cara:",
                    'options' => [
                        'Menciptakan lingkungan harian di mana Anda dikelilingi oleh bahasa target (media, percakapan, bacaan)',
                        'Menghafal rumus tata bahasa di papan tulis selama 8 jam tanpa interaksi',
                        'Membaca terjemahan dalam bahasa lokal tanpa pernah melihat teks aslinya',
                        'Menghindari mendengarkan musik atau menonton film bahasa target',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Immersion membiasakan indra pendengaran dan pola pikir kita untuk langsung mencerna bahasa target tanpa perlu menerjemahkan bolak-balik di dalam kepala.',
                ],
                [
                    'question' => 'Mengapa latihan berbicara (output) sama pentingnya dengan membaca/mendengarkan (input)?',
                    'options' => [
                        'Latihan berbicara melatih memori motorik organ bicara dan menguji hipotesis pemahaman secara langsung',
                        'Hanya untuk pamer kepada teman bahwa sudah bisa berbicara',
                        'Membaca dan mendengarkan sebenarnya tidak berguna dalam belajar bahasa',
                        'Berbicara tidak memerlukan pemahaman tata bahasa sama sekali',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Output memicu proses kognitif aktif yang mengubah pengetahuan pasif menjadi kompetensi aktif yang refleks dan percaya diri.',
                ],
            ];
        }
        // Kategori 4: Pemrograman & Teknologi (Python, Web, Data, Excel, dsb)
        elseif (str_contains($lower, 'python') || str_contains($lower, 'code') || str_contains($lower, 'data') || str_contains($lower, 'web') || str_contains($lower, 'excel') || str_contains($lower, 'laravel')) {
            $pool = [
                [
                    'question' => "Dalam pemecahan masalah algoritma {$skillName}, apa prinsip utama dari paradigma 'Clean Code'?",
                    'options' => [
                        'Kode mudah dibaca, memiliki penamaan ekspresif, dan modular dengan fungsi yang fokus pada satu tanggung jawab',
                        'Menuliskan seluruh logika aplikasi dalam satu baris fungsi terpanjang',
                        'Menggunakan nama variabel acak satu huruf (a, b, c) agar file hemat memori',
                        'Menghindari penggunaan dokumentasi atau struktur folder teratur',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Clean code memprioritaskan keterbacaan manusia dan pemeliharaan jangka panjang di atas kecerdikan trik sintaks yang membingungkan.',
                ],
                [
                    'question' => 'Struktur data mana yang ideal untuk menjamin pencarian elemen berdasarkan kunci unik (Key-Value) dengan kompleksitas rata-rata O(1)?',
                    'options' => [
                        'Hash Map / Dictionary',
                        'Singly Linked List',
                        'Array Linear Biasa',
                        'Binary Search Tree',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Hash Map memanfaatkan fungsi hash untuk langsung memetakan kunci ke lokasi memori, menghasilkan waktu akses instan konstan O(1).',
                ],
                [
                    'question' => "Prinsip 'DRY' dalam rekayasa perangkat lunak adalah singkatan dari:",
                    'options' => [
                        "'Don't Repeat Yourself' (Hindari duplikasi logika yang berulang)",
                        "'Do Run Yesterday'",
                        "'Database Relational Yield'",
                        "'Direct Resource Yielding'",
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Menghindari duplikasi kode memastikan perbaikan bug atau perubahan logika cukup dilakukan di satu tempat tanpa risiko inkonsistensi.',
                ],
                [
                    'question' => 'Apa fungsi utama dari version control system seperti Git dalam alur kerja tim?',
                    'options' => [
                        'Melacak riwayat perubahan, mengelola percabangan fitur (branching), dan memfasilitasi integrasi kode secara aman',
                        'Menggantikan server database utama dalam menyimpan data transaksi user',
                        'Mengubah kode program menjadi format file PDF',
                        'Mempercepat koneksi internet jaringan lokal secara otomatis',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Git memungkinkan banyak pengembang bekerja pada fitur berbeda secara simultan dan menggabungkannya tanpa saling menimpa pekerjaan.',
                ],
                [
                    'question' => "Konsep 'Asynchronous Programming' dirancang terutama untuk mengatasi masalah:",
                    'options' => [
                        'Operasi I/O lambat (seperti request API atau query database) agar tidak memblokir thread antarmuka utama',
                        'Ukuran monitor yang terlalu kecil bagi programmer',
                        'Ketiadaan listrik saat kompilasi kode',
                        'Kebutuhan mencetak kode sumber ke kertas fisik',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Operasi asinkron membuat aplikasi tetap responsif menerima input pengguna sementara proses pengambilan data latar belakang tetap berjalan.',
                ],
                [
                    'question' => "Ketika mengelola sekumpulan data besar, teknik 'Vectorization' (seperti pada library NumPy/Pandas) lebih diutamakan karena:",
                    'options' => [
                        'Mengeksekusi operasi data langsung pada blok array di level bahasa C tingkat rendah tanpa overhead loop bahasa tingkat tinggi',
                        'Mengubah data teks menjadi gambar lukisan artistik',
                        'Menghapus baris data yang dianggap tidak penting tanpa izin',
                        'Membuat grafik warna-warni secara otomatis',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Vektorisasi memanfaatkan instruksi SIMD prosesor modern, menghasilkan performa komputasi puluhan kali lebih kencang dibanding loop Python biasa.',
                ],
                [
                    'question' => "Prinsip keamanan web 'Never Trust User Input' diimplementasikan secara teknis melalui:",
                    'options' => [
                        'Validasi ketat, sanitasi data, dan penggunaan Prepared Statements untuk mencegah SQL Injection / XSS',
                        'Meminta pengguna mengisi formulir sebanyak 10 kali berturut-turut',
                        'Mematikan akses internet bagi seluruh pengunjung website',
                        'Menyimpan kata sandi secara polos (plaintext) agar mudah dicek',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Setiap input pengguna berpotensi mengandung muatan berbahaya sehingga wajib divalidasi dan di-escape sebelum dieksekusi query database.',
                ],
                [
                    'question' => "Apa tujuan mendasar dari pembuatan 'Unit Test' dalam pengembangan aplikasi?",
                    'options' => [
                        'Menguji unit fungsi terkecil secara terisolasi untuk memastikan perilaku kode sesuai ekspektasi spesifikasi',
                        'Menambah jumlah baris file agar proyek terlihat lebih besar',
                        'Menghapus file program yang sudah tidak dipakai',
                        'Menggantikan peran server produksi saat online',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Unit testing memberikan jaring pengaman saat refactoring sehingga bug baru langsung terdeteksi sebelum dirilis ke pengguna.',
                ],
            ];
        }
        // Kategori Universal / Umum untuk skill lainnya
        else {
            $pool = [
                [
                    'question' => "Dalam mendalami keahlian {$skillName}, fondasi utama yang paling menentukan keberhasilan jangka panjang adalah:",
                    'options' => [
                        'Pemahaman konsep inti secara fundamental dan latihan terstruktur berkelanjutan',
                        'Menghafal trik instan tanpa memahami latar belakang teorinya',
                        'Membeli perlengkapan termahal sebelum mulai belajar',
                        'Menghindari evaluasi hasil karya dari mentor berpengalaman',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Penguasaan dasar konseptual yang kuat memungkinkan Anda beradaptasi dengan variasi kasus baru secara mandiri dan percaya diri.',
                ],
                [
                    'question' => "Strategi 'Deliberate Practice' (Latihan Terarah) menekankan pada:",
                    'options' => [
                        'Berlatih pada batas kemampuan dengan fokus spesifik memperbaiki kelemahan di bawah bimbingan umpan balik objektif',
                        'Mengulang-ulang tugas yang sudah sangat mudah tanpa tantangan baru',
                        'Berlatih hanya saat suasana hati sedang ingin saja',
                        'Melakukan aktivitas secara multitasking tanpa konsentrasi mendalam',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Latihan terarah menuntut konsentrasi penuh pada aspek spesifik yang perlu ditingkatkan untuk melompati titik stagnasi kemampuan.',
                ],
                [
                    'question' => "Ketika menghadapi studi kasus kompleks pada {$skillName}, langkah awal pemecahan masalah yang paling bijak adalah:",
                    'options' => [
                        'Mendekomposisi masalah besar menjadi bagian-bagian kecil yang lebih mudah dikelola (Divide and Conquer)',
                        'Langsung menerapkan kesimpulan pertama yang terlintas tanpa analisis',
                        'Menyalahkan kondisi eksternal dan menunda pekerjaan',
                        'Mengerjakan semua aspek sekaligus secara serampangan',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Memecah masalah menjadi modul-modul kecil mempermudah identifikasi akar penyebab dan perumusan solusi sistematis.',
                ],
                [
                    'question' => 'Bagaimana cara terbaik mengukur kemajuan nyata (milestone) dalam proses pembelajaran keahlian ini?',
                    'options' => [
                        'Membuat portofolio proyek riil yang dapat dipresentasikan dan diuji coba oleh orang lain',
                        'Mengumpulkan sertifikat kehadiran seminar tanpa pernah mempraktikkannya',
                        'Menghitung jumlah jam belajar tanpa menghasilkan output nyata',
                        'Membandingkan diri secara negatif dengan orang lain di media sosial',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Portofolio berbasis hasil nyata adalah bukti konkret kompetensi yang diakui oleh komunitas profesional dan industri.',
                ],
                [
                    'question' => "Penerapan konsep 'Feedback Loop' yang sehat dalam komunitas pertukaran skill berfungsi untuk:",
                    'options' => [
                        'Memperoleh kritik membangun secara berkala guna mengoreksi kekeliruan sebelum menjadi kebiasaan buruk',
                        'Mencari pujian semata untuk menaikkan rasa bangga diri',
                        'Memperdebatkan perbedaan gaya belajar tanpa arah yang jelas',
                        'Menolak masukan orang lain karena merasa sudah paling paham',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Umpan balik yang cepat dan jujur dari rekan swap memangkas waktu belajar dan mempertajam kualitas eksekusi.',
                ],
                [
                    'question' => "Prinsip 'Pareto 80/20' saat mempelajari keahlian baru menyarankan kita untuk:",
                    'options' => [
                        'Mengidentifikasi 20% prinsip utama yang menghasilkan 80% dampak hasil terbesar di lapangan',
                        'Hanya mengerjakan 20% dari seluruh tugas yang diberikan mentor',
                        'Menghabiskan 80% waktu untuk beristirahat santai',
                        'Membaca 80 buku sekaligus dalam satu malam',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Fokus pada 20% pilar keterampilan paling esensial akan mempercepat kemampuan Anda berkarya secara produktif.',
                ],
                [
                    'question' => "Sikap mental 'Growth Mindset' saat mengalami kegagalan atau kesalahan dalam sesi latihan adalah:",
                    'options' => [
                        'Memandang kesalahan sebagai data berharga untuk belajar dan menyempurnakan strategi berikutnya',
                        'Menganggap diri memang tidak berbakat dan langsung menyerah',
                        'Menyembunyikan kesalahan dari mentor agar tidak ditegur',
                        'Menolak mencoba kembali tugas yang serupa di masa depan',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Kegagalan adalah bagian tak terpisahkan dari kurva belajar yang justru memperkuat ketahanan mental dan keahlian.',
                ],
                [
                    'question' => 'Dalam ekosistem SkillSwap, cara paling efektif untuk menguji apakah Anda benar-benar telah menguasai keahlian ini adalah:',
                    'options' => [
                        'Mampu mengajarkannya kembali kepada orang lain dengan bahasa sederhana dan mudah dipahami (Feynman Technique)',
                        'Menyimpan seluruh pengetahuan untuk diri sendiri agar tidak tersaingi',
                        'Menggunakan istilah-istilah rumit agar terdengar sangat ahli di depan pemula',
                        'Menghindari sesi pertukaran ilmu bersama komunitas',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Teknik Feynman membuktikan bahwa jika Anda mampu menjelaskan suatu konsep rumit secara sederhana kepada orang lain, berarti Anda telah memahaminya secara mendalam.',
                ],
            ];
        }

        // Ambil sejumlah $count pertanyaan
        $selected = array_slice($pool, 0, $count);
        $result = [];

        foreach ($selected as $idx => $q) {
            $options = $q['options'];
            $correctText = $options[$q['correct_option']];
            shuffle($options);
            $newCorrectOption = array_search($correctText, $options, true);

            $result[] = [
                'id' => 1000 + $idx + 1,
                'question' => $q['question'],
                'options' => array_values($options),
                'correct_option' => $newCorrectOption !== false ? (int) $newCorrectOption : 0,
                'explanation' => $q['explanation'],
                'points' => 15,
                'difficulty' => 'medium',
            ];
        }

        return $result;
    }
}
