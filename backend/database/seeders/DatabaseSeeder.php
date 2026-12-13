<?php

namespace Database\Seeders;

use App\Models\AiLog;
use App\Models\Badge;
use App\Models\Battle;
use App\Models\BattleAnswer;
use App\Models\BattleQuestion;
use App\Models\BattleRound;
use App\Models\Conversation;
use App\Models\MatchModel;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Report;
use App\Models\Review;
use App\Models\Skill;
use App\Models\SkillCategory;
use App\Models\SwapMeeting;
use App\Models\SwapSession;
use App\Models\User;
use App\Models\UserActivityDay;
use App\Models\UserSkill;
use App\Models\VideoCall;
use App\Models\VideoCallParticipant;
use App\Models\XpTransaction;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Kategori & Daftar Skill Lengkap (Umum, Mahasiswa, SMK, SMA, SMP, SD)
        $this->call(SkillCatalogSeeder::class);

        $catWeb = SkillCategory::firstOrCreate(['name' => 'Mahasiswa & Karir Profesional']);
        $catMobile = SkillCategory::firstOrCreate(['name' => 'Mahasiswa & Karir Profesional']);
        $catDesign = SkillCategory::firstOrCreate(['name' => 'Mahasiswa & Karir Profesional']);
        $catData = SkillCategory::firstOrCreate(['name' => 'Mahasiswa & Karir Profesional']);
        $catLanguage = SkillCategory::firstOrCreate(['name' => 'Bahasa Asing & Komunikasi']);
        $catMusic = SkillCategory::firstOrCreate(['name' => 'Umum & Keterampilan Praktis']);
        $catBusiness = SkillCategory::firstOrCreate(['name' => 'Mahasiswa & Karir Profesional']);

        // 2. Daftar Skill
        $skillsData = [
            ['cat' => $catWeb, 'name' => 'Laravel Framework', 'desc' => 'Modern PHP web application development'],
            ['cat' => $catWeb, 'name' => 'Tailwind CSS', 'desc' => 'Utility-first CSS framework for rapid UI styling'],
            ['cat' => $catWeb, 'name' => 'Vue.js & Inertia', 'desc' => 'Reactive frontend components & SPA architecture'],
            ['cat' => $catMobile, 'name' => 'React Native & Expo', 'desc' => 'Cross-platform mobile applications for iOS and Android'],
            ['cat' => $catMobile, 'name' => 'Flutter & Dart', 'desc' => 'High performance mobile UI toolkit by Google'],
            ['cat' => $catDesign, 'name' => 'Figma UI/UX Design', 'desc' => 'Wireframing, prototyping, and design system creation'],
            ['cat' => $catDesign, 'name' => 'Motion Graphics & Blender', 'desc' => '3D modeling, rendering and animation basics'],
            ['cat' => $catData, 'name' => 'Python for Machine Learning', 'desc' => 'Scikit-learn, Pandas, PyTorch and AI fundamentals'],
            ['cat' => $catLanguage, 'name' => 'Bahasa Jepang (JLPT N3-N2)', 'desc' => 'Percakapan sehari-hari, kanji, dan tata bahasa praktis'],
            ['cat' => $catLanguage, 'name' => 'Bahasa Inggris Bisnis', 'desc' => 'Professional email, presentation, and interview mastery'],
            ['cat' => $catMusic, 'name' => 'Gitar Akustik & Fingerstyle', 'desc' => 'Chords, arpeggios, fingerstyle rhythm and techniques'],
            ['cat' => $catBusiness, 'name' => 'SEO & Technical Copywriting', 'desc' => 'Keyword research, on-page optimization, and conversions'],
        ];

        $skills = [];
        foreach ($skillsData as $s) {
            $skills[$s['name']] = Skill::firstOrCreate(
                ['name' => $s['name']],
                ['category_id' => $s['cat']->id, 'description' => $s['desc'], 'is_active' => 1]
            );
        }

        // 3. Badges (Badge streak sudah ada di schema, tambahkan lencana lain)
        $badgeBattle = Badge::firstOrCreate(
            ['criteria_key' => 'battle_champ'],
            ['name' => 'Battle Champion', 'description' => 'Memenangkan 5 pertarungan 1v1', 'icon' => 'bi-trophy']
        );
        $badgeMentor = Badge::firstOrCreate(
            ['criteria_key' => 'top_mentor'],
            ['name' => 'Top Mentor', 'description' => 'Mendapatkan rating bintang 5 di 3 sesi berturut-turut', 'icon' => 'bi-star-fill']
        );
        $badgeStreak7 = Badge::where('criteria_key', 'streak_7')->first();
        $badgeStreak30 = Badge::where('criteria_key', 'streak_30')->first();

        // 4. Pengguna (Users)
        $todayWib = Carbon::now('Asia/Jakarta')->toDateString();

        $admin = User::firstOrCreate(
            ['email' => 'admin@skillswap.id'],
            [
                'name' => 'Super Administrator',
                'username' => 'admin_skillswap',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'avatar' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=200&auto=format&fit=crop&q=80',
                'bio' => 'SkillSwap Platform Head of Moderation & System Quality.',
                'location' => 'Jakarta, Indonesia',
                'phone' => '081299887766',
                'level' => 10,
                'xp' => 1050,
                'rating' => 5.00,
                'total_swaps' => 45,
                'streak_count' => 32,
                'longest_streak' => 32,
                'last_activity_date' => $todayWib,
                'is_active' => 1,
                'is_online' => 1,
                'email_verified_at' => now(),
            ]
        );

        $budi = User::firstOrCreate(
            ['email' => 'budi@example.com'],
            [
                'name' => 'Budi Santoso',
                'username' => 'budi_dev',
                'password' => Hash::make('password'),
                'role' => 'user',
                'avatar' => 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200&auto=format&fit=crop&q=80',
                'bio' => 'Senior Backend Laravel & PHP enthusiast. Ingin belajar UI/UX Figma dan Bahasa Jepang.',
                'location' => 'Bandung, Indonesia',
                'phone' => '081234567890',
                'level' => 3,
                'xp' => 240, // tier: 200
                'rating' => 4.90,
                'total_swaps' => 12,
                'streak_count' => 8,
                'longest_streak' => 15,
                'last_activity_date' => $todayWib,
                'is_active' => 1,
                'is_online' => 1,
                'email_verified_at' => now(),
            ]
        );

        $siti = User::firstOrCreate(
            ['email' => 'siti@example.com'],
            [
                'name' => 'Siti Nurhaliza',
                'username' => 'siti_design',
                'password' => Hash::make('password'),
                'role' => 'user',
                'avatar' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=200&auto=format&fit=crop&q=80',
                'bio' => 'Lead Product Designer di tech startup. Mengajarkan Figma & Design System, mencari partner Laravel.',
                'location' => 'Yogyakarta, Indonesia',
                'phone' => '081223344556',
                'level' => 2,
                'xp' => 180, // tier: 150
                'rating' => 5.00,
                'total_swaps' => 8,
                'streak_count' => 7,
                'longest_streak' => 10,
                'last_activity_date' => $todayWib,
                'is_active' => 1,
                'is_online' => 1,
                'email_verified_at' => now(),
            ]
        );

        $andi = User::firstOrCreate(
            ['email' => 'andi@example.com'],
            [
                'name' => 'Andi Wijaya',
                'username' => 'andi_mobile',
                'password' => Hash::make('password'),
                'role' => 'user',
                'avatar' => 'https://images.unsplash.com/photo-1570295999919-56ceb5ecca61?w=200&auto=format&fit=crop&q=80',
                'bio' => 'Mobile Developer spesialis React Native Expo & Flutter. Ingin belajar Python Machine Learning.',
                'location' => 'Surabaya, Indonesia',
                'phone' => '081334455667',
                'level' => 2,
                'xp' => 110, // tier: 100
                'rating' => 4.80,
                'total_swaps' => 6,
                'streak_count' => 4,
                'longest_streak' => 6,
                'last_activity_date' => $todayWib,
                'is_active' => 1,
                'is_online' => 0,
                'email_verified_at' => now(),
            ]
        );

        $dewi = User::firstOrCreate(
            ['email' => 'dewi@example.com'],
            [
                'name' => 'Dewi Lestari',
                'username' => 'dewi_japan',
                'password' => Hash::make('password'),
                'role' => 'user',
                'avatar' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?w=200&auto=format&fit=crop&q=80',
                'bio' => 'Native-level Japanese interpreter (JLPT N1). Belajar Web Dev dasar & SEO Copywriting.',
                'location' => 'Jakarta Selatan, Indonesia',
                'phone' => '081556677889',
                'level' => 1,
                'xp' => 70, // tier: 50
                'rating' => 4.75,
                'total_swaps' => 3,
                'streak_count' => 3,
                'longest_streak' => 5,
                'last_activity_date' => $todayWib,
                'is_active' => 1,
                'is_online' => 1,
                'email_verified_at' => now(),
            ]
        );

        $reza = User::firstOrCreate(
            ['email' => 'reza@example.com'],
            [
                'name' => 'Reza Pratama',
                'username' => 'reza_newbie',
                'password' => Hash::make('password'),
                'role' => 'user',
                'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=200&auto=format&fit=crop&q=80',
                'bio' => 'Baru memulai perjalanan koding. Ingin belajar Laravel dan Gitar Akustik.',
                'location' => 'Semarang, Indonesia',
                'phone' => '081667788990',
                'level' => 1,
                'xp' => 30, // tier: 0 (belum bisa battle)
                'rating' => 0.00,
                'total_swaps' => 0,
                'streak_count' => 1,
                'longest_streak' => 1,
                'last_activity_date' => $todayWib,
                'is_active' => 1,
                'is_online' => 0,
                'email_verified_at' => now(),
            ]
        );

        // 5. User Skills (Teach & Learn)
        $userSkills = [
            // Budi
            ['user' => $budi, 'skill' => $skills['Laravel Framework'], 'type' => 'teach', 'level' => 'advanced', 'verified' => 1],
            ['user' => $budi, 'skill' => $skills['Tailwind CSS'], 'type' => 'teach', 'level' => 'intermediate', 'verified' => 1],
            ['user' => $budi, 'skill' => $skills['Figma UI/UX Design'], 'type' => 'learn', 'level' => 'beginner', 'verified' => 0],
            ['user' => $budi, 'skill' => $skills['Bahasa Jepang (JLPT N3-N2)'], 'type' => 'learn', 'level' => 'beginner', 'verified' => 0],
            // Siti
            ['user' => $siti, 'skill' => $skills['Figma UI/UX Design'], 'type' => 'teach', 'level' => 'advanced', 'verified' => 1],
            ['user' => $siti, 'skill' => $skills['Motion Graphics & Blender'], 'type' => 'teach', 'level' => 'intermediate', 'verified' => 1],
            ['user' => $siti, 'skill' => $skills['Laravel Framework'], 'type' => 'learn', 'level' => 'beginner', 'verified' => 0],
            // Andi
            ['user' => $andi, 'skill' => $skills['React Native & Expo'], 'type' => 'teach', 'level' => 'advanced', 'verified' => 1],
            ['user' => $andi, 'skill' => $skills['Python for Machine Learning'], 'type' => 'learn', 'level' => 'beginner', 'verified' => 0],
            // Dewi
            ['user' => $dewi, 'skill' => $skills['Bahasa Jepang (JLPT N3-N2)'], 'type' => 'teach', 'level' => 'advanced', 'verified' => 1],
            ['user' => $dewi, 'skill' => $skills['SEO & Technical Copywriting'], 'type' => 'learn', 'level' => 'beginner', 'verified' => 0],
        ];

        foreach ($userSkills as $us) {
            UserSkill::firstOrCreate(
                ['user_id' => $us['user']->id, 'skill_id' => $us['skill']->id, 'type' => $us['type']],
                ['level' => $us['level'], 'is_verified' => $us['verified']]
            );
        }

        // 6. Badges Attachment
        if ($badgeStreak7 && ! $budi->badges()->where('badge_id', $badgeStreak7->id)->exists()) {
            $budi->badges()->attach($badgeStreak7->id, ['earned_at' => now()->subDays(1)]);
        }
        if ($badgeStreak7 && ! $siti->badges()->where('badge_id', $badgeStreak7->id)->exists()) {
            $siti->badges()->attach($badgeStreak7->id, ['earned_at' => now()]);
        }
        if ($badgeBattle && ! $budi->badges()->where('badge_id', $badgeBattle->id)->exists()) {
            $budi->badges()->attach($badgeBattle->id, ['earned_at' => now()->subDays(3)]);
        }

        // 7. Activity Days
        UserActivityDay::firstOrCreate(['user_id' => $budi->id, 'activity_date' => $todayWib]);
        UserActivityDay::firstOrCreate(['user_id' => $budi->id, 'activity_date' => Carbon::parse($todayWib)->subDay()->toDateString()]);
        UserActivityDay::firstOrCreate(['user_id' => $siti->id, 'activity_date' => $todayWib]);

        // 8. Soal Battle Bank (AI & Manual)
        $questionsData = [
            [
                'skill' => $skills['Laravel Framework'],
                'question' => 'Artisan command mana yang digunakan untuk menjalankan antrean queue worker sebagai daemon background?',
                'options' => ['php artisan queue:work', 'php artisan queue:listen', 'php artisan queue:restart', 'php artisan queue:process'],
                'correct' => 0,
                'difficulty' => 'easy',
                'explanation' => 'Perintah queue:work menjalankan worker sebagai daemon dengan performa optimal tanpa reload framework per job.',
            ],
            [
                'skill' => $skills['Laravel Framework'],
                'question' => 'Method Eloquent apa yang digunakan untuk mencegah N+1 query problem saat mengambil relasi?',
                'options' => ['with()', 'load()', 'join()', 'has()'],
                'correct' => 0,
                'difficulty' => 'medium',
                'explanation' => 'Eager loading dengan with() mengeksekusi query relasi dalam satu batch (WHERE IN), mencegah N+1 issue.',
            ],
            [
                'skill' => $skills['React Native & Expo'],
                'question' => 'Hook apa yang disediakan React Navigation untuk mengakses objek navigation di functional component bersarang?',
                'options' => ['useNavigation()', 'useRoute()', 'useHistory()', 'useNavigator()'],
                'correct' => 0,
                'difficulty' => 'easy',
                'explanation' => 'useNavigation() memberikan akses ke prop navigation tanpa harus passing prop manual melalui pohon komponen.',
            ],
            [
                'skill' => $skills['Figma UI/UX Design'],
                'question' => 'Fitur Figma apa yang paling esensial untuk membuat komponen tombol yang fleksibel menyesuaikan panjang teks dan padding?',
                'options' => ['Auto Layout', 'Component Sets', 'Smart Animate', 'Variant Inspector'],
                'correct' => 0,
                'difficulty' => 'medium',
                'explanation' => 'Auto Layout menerapkan layout berbasis flexbox yang otomatis menyesuaikan padding dan dimensi saat konten berubah.',
            ],
            [
                'skill' => $skills['Python for Machine Learning'],
                'question' => 'Library Python apa yang menjadi standar industri untuk manipulasi DataFrame dan analisis tabular data?',
                'options' => ['Pandas', 'NumPy', 'SciPy', 'Matplotlib'],
                'correct' => 0,
                'difficulty' => 'easy',
                'explanation' => 'Pandas menyediakan struktur data DataFrame yang efisien untuk membersihkan dan mentransformasi data tabular.',
            ],
            [
                'skill' => $skills['Bahasa Jepang (JLPT N3-N2)'],
                'question' => 'Manakah partikel bahasa Jepang yang tepat untuk menandai subjek topik utama dalam sebuah kalimat umum?',
                'options' => ['は (wa)', 'が (ga)', 'を (o)', 'に (ni)'],
                'correct' => 0,
                'difficulty' => 'easy',
                'explanation' => 'Partikel は (dibaca wa) berfungsi sebagai topic marker yang menandai apa yang sedang dibicarakan.',
            ],
        ];

        $savedQuestions = [];
        foreach ($questionsData as $qd) {
            $savedQuestions[] = BattleQuestion::firstOrCreate(
                ['skill_id' => $qd['skill']->id, 'question' => $qd['question']],
                [
                    'options' => $qd['options'],
                    'correct_option' => $qd['correct'],
                    'points' => 10,
                    'difficulty' => $qd['difficulty'],
                    'explanation' => $qd['explanation'],
                    'source' => 'ai',
                    'status' => 'approved',
                    'ai_model' => 'gemini-1.5-pro',
                    'created_by' => $admin->id,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                ]
            );
        }

        // 9. Match Suggestion
        $match = MatchModel::firstOrCreate(
            [
                'user_a_id' => $budi->id,
                'user_b_id' => $siti->id,
                'skill_a_id' => $skills['Laravel Framework']->id,
                'skill_b_id' => $skills['Figma UI/UX Design']->id,
            ],
            [
                'match_score' => 96.50,
                'status' => 'accepted',
                'match_source' => 'ai_semantic',
                'score_breakdown' => ['skill_fit' => 98, 'schedule_overlap' => 95, 'rating_weight' => 96],
                'ai_reason' => 'Budi ahli Laravel dan butuh belajar Figma. Siti expert Figma butuh belajar Laravel. Rating keduanya di atas 4.8.',
            ]
        );

        // 10. Conversation & Messages
        $userOneId = min($budi->id, $siti->id);
        $userTwoId = max($budi->id, $siti->id);
        $conv = Conversation::firstOrCreate(
            ['user_one_id' => $userOneId, 'user_two_id' => $userTwoId],
            ['last_message_at' => now()]
        );

        Message::firstOrCreate(
            ['conversation_id' => $conv->id, 'sender_id' => $budi->id, 'body' => 'Halo Mbak Siti! Salam kenal, siap swap Laravel dengan Figma?'],
            ['type' => 'text', 'read_at' => now()]
        );
        Message::firstOrCreate(
            ['conversation_id' => $conv->id, 'sender_id' => $siti->id, 'body' => 'Halo Mas Budi! Siap banget, kapan ada waktu untuk sesi video call 20 menit?'],
            ['type' => 'text', 'read_at' => now()]
        );

        // 11. Swap Session
        $swapSession = SwapSession::firstOrCreate(
            [
                'pair_low_id' => $userOneId,
                'pair_high_id' => $userTwoId,
                'requester_id' => $budi->id,
                'partner_id' => $siti->id,
            ],
            [
                'match_id' => $match->id,
                'conversation_id' => $conv->id,
                'requester_skill_id' => $skills['Laravel Framework']->id,
                'partner_skill_id' => $skills['Figma UI/UX Design']->id,
                'status' => 'completed',
                'message' => 'Halo Siti, yuk barter ilmu Laravel & Figma!',
                'accepted_at' => now()->subDays(2),
                'completed_at' => now()->subDay(),
            ]
        );

        // 12. Swap Meetings (Sesi Inti 1 & 2)
        $meeting1 = SwapMeeting::firstOrCreate(
            ['swap_id' => $swapSession->id, 'meeting_no' => 1],
            [
                'teacher_id' => $budi->id,
                'learner_id' => $siti->id,
                'skill_id' => $skills['Laravel Framework']->id,
                'status' => 'completed',
                'scheduled_at' => now()->subDays(2)->addHours(14),
                'proposed_by' => $budi->id,
                'confirmed_at' => now()->subDays(2)->addHours(10),
                'started_at' => now()->subDays(2)->addHours(14),
                'completed_at' => now()->subDays(2)->addHours(14)->addMinutes(25),
                'valid_duration_seconds' => 1500, // 25 menit (sah: 600 - 1800s)
                'xp_awarded' => 50,
            ]
        );

        $vc1 = VideoCall::firstOrCreate(
            ['meeting_id' => $meeting1->id, 'room_id' => 'room-swap-1-'.$swapSession->id],
            [
                'started_at' => $meeting1->started_at,
                'ended_at' => $meeting1->completed_at,
                'duration_seconds' => 1500,
            ]
        );

        VideoCallParticipant::firstOrCreate(['call_id' => $vc1->id, 'user_id' => $budi->id], ['joined_at' => $meeting1->started_at, 'left_at' => $meeting1->completed_at]);
        VideoCallParticipant::firstOrCreate(['call_id' => $vc1->id, 'user_id' => $siti->id], ['joined_at' => $meeting1->started_at, 'left_at' => $meeting1->completed_at]);

        $meeting2 = SwapMeeting::firstOrCreate(
            ['swap_id' => $swapSession->id, 'meeting_no' => 2],
            [
                'teacher_id' => $siti->id,
                'learner_id' => $budi->id,
                'skill_id' => $skills['Figma UI/UX Design']->id,
                'status' => 'completed',
                'scheduled_at' => now()->subDay()->addHours(15),
                'proposed_by' => $siti->id,
                'confirmed_at' => now()->subDay()->addHours(11),
                'started_at' => now()->subDay()->addHours(15),
                'completed_at' => now()->subDay()->addHours(15)->addMinutes(20),
                'valid_duration_seconds' => 1200, // 20 menit (sah)
                'xp_awarded' => 40,
            ]
        );

        // 13. Reviews
        Review::firstOrCreate(
            ['session_id' => $swapSession->id, 'reviewer_id' => $budi->id],
            [
                'reviewee_id' => $siti->id,
                'rating' => 5,
                'comment' => 'Penjelasan Figma Auto Layout dari Mbak Siti sangat jelas dan aplikatif. Sangat recommended!',
            ]
        );
        Review::firstOrCreate(
            ['session_id' => $swapSession->id, 'reviewer_id' => $siti->id],
            [
                'reviewee_id' => $budi->id,
                'rating' => 5,
                'comment' => 'Mas Budi sangat sabar menjelaskan arsitektur Laravel Controller dan Eloquent. Mantap!',
            ]
        );

        // 14. XP Transactions
        XpTransaction::firstOrCreate(
            ['user_id' => $budi->id, 'reason' => 'meeting_completed', 'ref_type' => 'meeting', 'ref_id' => $meeting1->id],
            ['amount' => 50]
        );
        XpTransaction::firstOrCreate(
            ['user_id' => $siti->id, 'reason' => 'meeting_completed', 'ref_type' => 'meeting', 'ref_id' => $meeting1->id],
            ['amount' => 50]
        );

        // 15. Battle 1v1 Arena Record (Budi vs Siti, Laravel skill, tier 150/150 or 50)
        $battle = Battle::firstOrCreate(
            [
                'skill_id' => $skills['Laravel Framework']->id,
                'player1_id' => $budi->id,
                'player2_id' => $siti->id,
                'tier' => 150,
            ],
            [
                'difficulty' => 'medium',
                'status' => 'finished',
                'player1_score' => 280,
                'player2_score' => 190,
                'winner_id' => $budi->id,
                'result' => 'player1',
                'xp_pool' => 250, // 100 + tier 150 = 250
                'player1_xp_gain' => 150,
                'player2_xp_gain' => 100,
                'started_at' => now()->subDays(1),
                'finished_at' => now()->subDays(1)->addMinutes(3),
            ]
        );

        // Battle Rounds & Answers
        if (isset($savedQuestions[0])) {
            BattleRound::firstOrCreate(
                ['battle_id' => $battle->id, 'round_no' => 1],
                ['question_id' => $savedQuestions[0]->id, 'time_limit_seconds' => 6, 'started_at' => now()->subDays(1)]
            );
            BattleAnswer::firstOrCreate(
                ['battle_id' => $battle->id, 'question_id' => $savedQuestions[0]->id, 'user_id' => $budi->id],
                ['chosen_option' => 0, 'is_correct' => 1, 'points_earned' => 165, 'time_taken_ms' => 2100]
            );
            BattleAnswer::firstOrCreate(
                ['battle_id' => $battle->id, 'question_id' => $savedQuestions[0]->id, 'user_id' => $siti->id],
                ['chosen_option' => 0, 'is_correct' => 1, 'points_earned' => 120, 'time_taken_ms' => 4800]
            );
        }

        // 16. AI Logs
        AiLog::firstOrCreate(
            ['feature' => 'question_generation', 'skill_id' => $skills['Laravel Framework']->id, 'model' => 'gemini-1.5-pro'],
            [
                'prompt_tokens' => 240,
                'completion_tokens' => 380,
                'status' => 'success',
                'battle_id' => $battle->id,
            ]
        );
        AiLog::firstOrCreate(
            ['feature' => 'matching', 'user_id' => $budi->id, 'model' => 'text-embedding-004'],
            [
                'prompt_tokens' => 150,
                'completion_tokens' => 50,
                'status' => 'success',
            ]
        );

        // 17. Notifications
        Notification::firstOrCreate(
            ['user_id' => $budi->id, 'title' => 'Sesi Swap Selesai! 🎉'],
            ['body' => 'Kamu mendapatkan 50 XP dari sesi belajar bersama Siti Nurhaliza.', 'is_read' => 1]
        );
        Notification::firstOrCreate(
            ['user_id' => $budi->id, 'title' => 'Streak 8 Hari Tercapai! 🔥'],
            ['body' => 'Pertahankan rutinitas belajarmu untuk meraih lencana Streak 30 Hari.', 'is_read' => 0]
        );

        // 18. Sample Moderation Report
        Report::firstOrCreate(
            ['reporter_id' => $andi->id, 'reported_id' => $reza->id],
            [
                'reason' => 'User tidak hadir pada jadwal yang telah disepakati tanpa konfirmasi.',
                'status' => 'open',
            ]
        );
    }
}
