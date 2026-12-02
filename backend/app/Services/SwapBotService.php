<?php

namespace App\Services;

use App\Models\Battle;
use App\Models\BattleQuestion;
use App\Models\BattleRound;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Skill;
use App\Models\SwapSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SwapBotService
{
    /**
     * Evaluate recent chat and session metadata to produce SwapBot response.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function evaluate(Conversation $conversation, array $options = []): array
    {
        // 1. Resolve User A and User B
        $userA = $conversation->userOne ?: User::find($conversation->user_one_id);
        $userB = $conversation->userTwo ?: User::find($conversation->user_two_id);

        if (! $userA || ! $userB) {
            return $this->buildSilentResponse([], 'User metadata not found');
        }

        // 2. Resolve SwapSession if available
        $swapSession = SwapSession::where(function ($q) use ($userA, $userB) {
            $q->where('requester_id', $userA->id)->where('partner_id', $userB->id);
        })->orWhere(function ($q) use ($userA, $userB) {
            $q->where('requester_id', $userB->id)->where('partner_id', $userA->id);
        })->latest()->first();

        // 3. Extract metadata
        $userATeach = $options['user_a_teach_skill'] ?? $swapSession?->requesterSkill?->name ?? 'Desain UI/UX & Figma';
        $userALearn = $options['user_a_learn_skill'] ?? $swapSession?->partnerSkill?->name ?? 'Python & Backend Automation';
        $userBTeach = $options['user_b_teach_skill'] ?? $swapSession?->partnerSkill?->name ?? 'Python & Data Automation';
        $userBLearn = $options['user_b_learn_skill'] ?? $swapSession?->requesterSkill?->name ?? 'Desain UI/UX & Figma';

        $userALevel = $options['user_a_level'] ?? $userA->level ?? 2;
        $userBLevel = $options['user_b_level'] ?? $userB->level ?? 3;

        $userATimezone = $options['user_a_timezone'] ?? 'Asia/Jakarta (WIB)';
        $userBTimezone = $options['user_b_timezone'] ?? 'Asia/Makassar (WITA)';

        // Status Sesi
        $sessionStatus = $options['session_status'] ?? null;
        if (! $sessionStatus) {
            if (! $swapSession) {
                $sessionStatus = 'NEW';
            } elseif ($swapSession->status === 'completed') {
                $sessionStatus = 'COMPLETED';
            } elseif ($swapSession->status === 'scheduled') {
                $sessionStatus = 'SCHEDULED';
            } elseif ($swapSession->status === 'accepted') {
                $sessionStatus = 'ONGOING';
            } else {
                $sessionStatus = 'NEW';
            }
        }

        // 4. Retrieve chat messages
        $messages = Message::where('conversation_id', $conversation->id)
            ->orderBy('created_at', 'asc')
            ->get();

        $messageCount = $messages->count();
        $recentMessages = $messages->slice(-12)->values();

        // Calculate active duration
        $firstMsgTime = $messages->first()?->created_at ?: now();
        $lastMsgTime = $messages->last()?->created_at ?: now();
        $activeDurationMinutes = (int) ($options['active_duration_minutes'] ?? max(5, $firstMsgTime->diffInMinutes($lastMsgTime)));

        // 5. Retrieve running notes from Cache or database
        $notesCacheKey = "swapbot_notes_conv_{$conversation->id}";
        $accumulatedNotes = [];
        try {
            $accumulatedNotes = Cache::store('file')->get($notesCacheKey, [
                "Tujuan belajar: Pertukaran antara {$userA->name} ({$userATeach}) dan {$userB->name} ({$userBTeach})",
            ]);
        } catch (\Throwable $e) {
            $accumulatedNotes = [
                "Tujuan belajar: Pertukaran antara {$userA->name} ({$userATeach}) dan {$userB->name} ({$userBTeach})",
            ];
        }

        if (! is_array($accumulatedNotes)) {
            $accumulatedNotes = [];
        }

        // Sanitize running notes: filter out any corrupted JSON strings or invalid entries
        $accumulatedNotes = array_values(array_filter($accumulatedNotes, function ($note) {
            $str = trim((string) $note);
            if (empty($str)) {
                return false;
            }
            if (str_starts_with($str, '{') || str_contains($str, '"action_triggered"') || str_contains($str, '"phase"') || str_contains($str, '{"') || str_contains($str, '• {')) {
                return false;
            }
            return true;
        }));

        if (empty($accumulatedNotes)) {
            $accumulatedNotes = [
                "Tujuan belajar: Pertukaran antara {$userA->name} ({$userATeach}) dan {$userB->name} ({$userBTeach})",
            ];
        }

        // 6. Dominant skill detection
        $currentDominantSkill = $options['current_dominant_skill'] ?? $this->detectDominantSkill($recentMessages, $userATeach, $userBTeach);

        // 7. Background Note-Taking: Extract any new definitions, tips, steps
        $extractedNotes = $this->extractNotesFromMessages($recentMessages, $accumulatedNotes);
        $updatedRunningNotes = array_values(array_unique(array_merge($accumulatedNotes, $extractedNotes)));
        try {
            Cache::store('file')->put($notesCacheKey, $updatedRunningNotes, now()->addDays(7));
        } catch (\Throwable $e) {
        }

        // 8. Trigger Evaluation Engine
        $lastUserMsg = $recentMessages->where('type', '!=', 'swapbot')->last();
        $lastUserText = strtolower(trim($lastUserMsg?->body ?? ''));
        $rawLastUserText = trim($lastUserMsg?->body ?? '');

        // PRIORITY: INTERACTIVE AI CO-PILOT (@ai, @swapbot, or explicit trigger_type)
        $isExplicitAiCall = (
            str_contains($lastUserText, '@ai') ||
            str_contains($lastUserText, '@swapbot') ||
            str_starts_with($lastUserText, '!ai') ||
            ! empty($options['trigger_type'])
        );

        if ($isExplicitAiCall) {
            $prompt = ! empty($options['trigger_type']) ? $options['trigger_type'] : $rawLastUserText;
            $caller = ($lastUserMsg && $lastUserMsg->sender_id === $userB->id) ? $userB : $userA;

            return $this->handleAiCopilotRequest(
                $prompt,
                $currentDominantSkill,
                $userA,
                $userB,
                $userATeach,
                $userBTeach,
                $updatedRunningNotes,
                $caller
            );
        }

        // TRIGGER 1: SESSION_KICKOFF
        $hasKickoffAlready = $messages->where('type', 'swapbot')->filter(function ($m) {
            $data = json_decode($m->body, true);

            return ($data['action_triggered'] ?? '') === 'SESSION_KICKOFF';
        })->isNotEmpty();

        if ($sessionStatus === 'NEW' && (! $hasKickoffAlready || $messageCount <= 1)) {
            $kickoffText = "Halo {$userA->name} & {$userB->name}! 👋 {$userB->name} siap berbagi seputar {$userBTeach}, dan {$userA->name} siap bantu soal {$userATeach}. Mau mulai dari topik dasar yang mana dulu nih?";

            return [
                'phase' => 'PHASE_1_START',
                'action_triggered' => 'SESSION_KICKOFF',
                'should_send_message' => true,
                'should_speak' => true,
                'chat_message' => $kickoffText,
                'message' => $kickoffText,
                'updated_running_notes' => $updatedRunningNotes,
                'ui_component' => [
                    'type' => 'NONE',
                    'payload' => (object) [],
                ],
            ];
        }

        // TRIGGER 7: POST_RATING_REWARD
        if ($sessionStatus === 'COMPLETED' || ($options['is_just_rated'] ?? false)) {
            $badgeUserA = $userALevel > $userBLevel ? 'Mentor Responsif' : 'Pembelajar Aktif';
            $badgeUserB = $badgeUserA === 'Mentor Responsif' ? 'Pembelajar Aktif' : 'Komunikator Jelas';
            $rewardText = "Selamat {$userA->name} & {$userB->name}! Sesi swap telah selesai dengan sukses 🎉 Masing-masing mendapatkan +150 XP. Terus asah pemahamanmu lewat tantangan Duel 1v1 ya!";

            return [
                'phase' => 'PHASE_3_END',
                'action_triggered' => 'POST_RATING_REWARD',
                'should_send_message' => true,
                'should_speak' => true,
                'chat_message' => $rewardText,
                'message' => $rewardText,
                'updated_running_notes' => $updatedRunningNotes,
                'ui_component' => [
                    'type' => 'GAMIFICATION_AND_BATTLE_CARD',
                    'payload' => [
                        'xp_awarded' => 150,
                        'awarded_badges' => [
                            ['user' => $userA->name, 'badge_name' => $badgeUserA],
                            ['user' => $userB->name, 'badge_name' => $badgeUserB],
                        ],
                        'cta_battle_topic' => $userALearn ?: $userATeach,
                    ],
                ],
            ];
        }

        // TRIGGER 6: SESSION_COMPLETION
        // Check for farewell / wrap-up intent (excluding brief pauses)
        if ($this->isFarewellIntent($lastUserText)) {
            $cleanNotes = array_values(array_filter($updatedRunningNotes, function ($note) {
                $str = trim((string) $note);

                return ! empty($str) && ! str_starts_with($str, '{') && ! str_contains($str, '"action_triggered"') && ! str_contains($str, '"phase"');
            }));
            $cleanNotes = array_map(function ($note) {
                return ltrim($note, "• \t\n\r\0\x0B");
            }, $cleanNotes);

            $takeaways = array_slice($cleanNotes, -4);
            if (empty($takeaways) || count($takeaways) <= 1) {
                $takeaways = [
                    "Pertukaran keahlian: {$userATeach} ⇄ {$userBTeach}",
                    "Pemahaman konsep dasar {$userATeach} & {$userBTeach}",
                    'Praktik implementasi langsung dan sesi tanya jawab interaktif',
                    'Umpan balik konstruktif antar-rekan belajar',
                ];
            }
            $completionText = 'Sesi belajar kalian sangat produktif hari ini! Berikut kartu rangkuman materi yang telah didiskusikan. Yuk konfirmasi dan selesaikan sesi untuk mengisi rating partner ⭐';

            return [
                'phase' => 'PHASE_3_END',
                'action_triggered' => 'SESSION_COMPLETION',
                'should_send_message' => true,
                'should_speak' => true,
                'chat_message' => $completionText,
                'message' => $completionText,
                'updated_running_notes' => $updatedRunningNotes,
                'ui_component' => [
                    'type' => 'SUMMARY_AND_COMPLETE_CARD',
                    'payload' => [
                        'final_key_takeaways' => $takeaways,
                        'skill_pair' => "{$userATeach} ⇄ {$userBTeach}",
                        'duration_minutes' => $activeDurationMinutes,
                    ],
                ],
            ];
        }

        // TRIGGER 2: SMART_SCHEDULING
        $schedulingMatch = $this->detectSchedulingIntent($lastUserText);
        if ($schedulingMatch) {
            $parsedIso = $schedulingMatch['iso'];
            $timeLabel = $schedulingMatch['label'];
            $schedulingText = "Jadwal swap terdeteksi untuk {$timeLabel}! SwapBot telah menyelaraskan zona waktu ({$userATimezone} & {$userBTimezone}) dan menyiapkan kartu jadwal dengan pengingat 15 menit otomatis 📅";

            return [
                'phase' => 'PHASE_1_START',
                'action_triggered' => 'SMART_SCHEDULING',
                'should_send_message' => true,
                'should_speak' => true,
                'chat_message' => $schedulingText,
                'message' => $schedulingText,
                'updated_running_notes' => array_values(array_unique(array_merge($updatedRunningNotes, [
                    "Jadwal pertemuan disepakati: {$timeLabel}",
                ]))),
                'ui_component' => [
                    'type' => 'CALENDAR_SYNC_CARD',
                    'payload' => [
                        'scheduled_datetime_iso' => $parsedIso,
                        'formatted_date_time' => $timeLabel,
                        'reminder_minutes_before' => 15,
                        'timezone_user_a' => $userATimezone,
                        'timezone_user_b' => $userBTimezone,
                        'topic' => "Pertukaran Keahlian: {$userATeach} & {$userBTeach}",
                    ],
                ],
            ];
        }

        // TRIGGER 4: RESOURCE_RECOMMENDER
        $resourceRequest = $this->detectResourceRequest($lastUserText);
        if ($resourceRequest) {
            $snippet = $this->generateResourceSnippet($currentDominantSkill, $lastUserText);
            $resourceText = "Pertanyaan yang bagus! Untuk mempermudah pemahaman topik {$currentDominantSkill}, berikut rumus & kerangka kerja praktis yang bisa langsung kalian terapkan 💡";

            return [
                'phase' => 'PHASE_2_DURING',
                'action_triggered' => 'RESOURCE_RECOMMENDER',
                'should_send_message' => true,
                'should_speak' => true,
                'chat_message' => $resourceText,
                'message' => $resourceText,
                'updated_running_notes' => array_values(array_unique(array_merge($updatedRunningNotes, [
                    "Referensi dipelajari: {$snippet['resource_title']}",
                ]))),
                'ui_component' => [
                    'type' => 'RESOURCE_SNIPPET_CARD',
                    'payload' => $snippet,
                ],
            ];
        }

        // TRIGGER 5: FAIR_TIME_BALANCER
        $hasNudgedFairTime = $messages->where('type', 'swapbot')->filter(function ($m) {
            $data = json_decode($m->body, true);

            return ($data['action_triggered'] ?? '') === 'FAIR_TIME_BALANCER';
        })->isNotEmpty();

        if ($activeDurationMinutes >= 25 && ! $hasNudgedFairTime) {
            $otherSkill = ($currentDominantSkill === $userATeach) ? $userBTeach : $userATeach;
            $balancerText = "Diskusi seputar {$currentDominantSkill} seru dan berbobot banget! Biar dua-duanya kebagian ilmu yang seimbang, mau gantian bahas {$otherSkill} sekarang? ⏱️";

            return [
                'phase' => 'PHASE_2_DURING',
                'action_triggered' => 'FAIR_TIME_BALANCER',
                'should_send_message' => true,
                'should_speak' => true,
                'chat_message' => $balancerText,
                'message' => $balancerText,
                'updated_running_notes' => $updatedRunningNotes,
                'ui_component' => [
                    'type' => 'NONE',
                    'payload' => (object) [],
                ],
            ];
        }

        // DEFAULT: TRIGGER 8: SILENT_MODE
        return $this->buildSilentResponse($updatedRunningNotes, 'Normal discussion flow');
    }

    /**
     * Get running notes for a conversation.
     *
     * @return array<int, string>
     */
    public function getAccumulatedNotes(Conversation $conversation): array
    {
        $notesCacheKey = "swapbot_notes_conv_{$conversation->id}";
        try {
            return Cache::store('file')->get($notesCacheKey, [
                'Belum ada catatan materi terakumulasi. Mulai berdiskusi untuk mengekstrak poin penting!',
            ]);
        } catch (\Throwable $e) {
            return [
                'Belum ada catatan materi terakumulasi. Mulai berdiskusi untuk mengekstrak poin penting!',
            ];
        }
    }

    /**
     * Helper to build a silent background response.
     */
    protected function buildSilentResponse(array $runningNotes, string $reason = ''): array
    {
        return [
            'phase' => 'BACKGROUND',
            'action_triggered' => 'SILENT_MODE',
            'should_send_message' => false,
            'should_speak' => false,
            'chat_message' => '',
            'message' => null,
            'updated_running_notes' => $runningNotes,
            'ui_component' => [
                'type' => 'NONE',
                'payload' => (object) [],
            ],
            'debug_reason' => $reason,
        ];
    }

    /**
     * Detect dominant skill based on keyword frequencies in recent conversation.
     */
    protected function detectDominantSkill($messages, string $skillA, string $skillB): string
    {
        $text = strtolower($messages->pluck('body')->implode(' '));
        $scoreA = 0;
        $scoreB = 0;

        $termsA = array_filter(explode(' ', strtolower($skillA)));
        $termsB = array_filter(explode(' ', strtolower($skillB)));

        foreach ($termsA as $term) {
            if (strlen($term) > 3) {
                $scoreA += substr_count($text, $term);
            }
        }
        foreach ($termsB as $term) {
            if (strlen($term) > 3) {
                $scoreB += substr_count($text, $term);
            }
        }

        return ($scoreB > $scoreA) ? $skillB : $skillA;
    }

    /**
     * Extract key points and definitions into running notes.
     */
    protected function extractNotesFromMessages($messages, array $existingNotes): array
    {
        $newNotes = [];

        foreach ($messages as $msg) {
            // Strictly exclude bot payloads, media, and voice notes
            if (in_array($msg->type, ['swapbot', 'image', 'video_call', 'audio', 'file'], true)) {
                continue;
            }

            $body = trim($msg->body ?? '');
            if (
                strlen($body) < 15 ||
                str_starts_with($body, '{') ||
                str_contains($body, '"action_triggered"') ||
                str_starts_with($body, '@ai') ||
                str_starts_with($body, '@swapbot')
            ) {
                continue;
            }

            $lower = strtolower($body);
            // Detect definition or key advice patterns
            if (
                str_contains($lower, 'artinya') ||
                str_contains($lower, 'fungsinya') ||
                str_contains($lower, 'caranya') ||
                str_contains($lower, 'langkahnya') ||
                str_contains($lower, 'kuncinya') ||
                str_contains($lower, 'tipsnya') ||
                str_contains($lower, 'rumusnya') ||
                str_contains($lower, 'prinsipnya') ||
                str_contains($lower, 'auto layout') ||
                str_contains($lower, 'component') ||
                str_contains($lower, 'function') ||
                str_contains($lower, 'present perfect') ||
                str_contains($lower, 'keigo')
            ) {
                // Take clean single sentence snippet
                $snippet = strtok($body, "\n");
                if (strlen($snippet) > 80) {
                    $snippet = substr($snippet, 0, 77).'...';
                }
                $formattedNote = ltrim($snippet, "•- \t\n\r\0\x0B");
                if (! in_array($formattedNote, $existingNotes, true) && ! in_array($formattedNote, $newNotes, true)) {
                    $newNotes[] = $formattedNote;
                }
            }
        }

        return array_slice($newNotes, 0, 3);
    }

    /**
     * Check if user message indicates session completion / farewell.
     */
    protected function isFarewellIntent(string $text): bool
    {
        if (empty($text)) {
            return false;
        }

        // Brief pauses exception
        if (
            str_contains($text, 'bentar') ||
            str_contains($text, 'makan dulu') ||
            str_contains($text, 'brb') ||
            str_contains($text, 'toilet') ||
            str_contains($text, 'tunggu') ||
            str_contains($text, 'sebentar') ||
            str_contains($text, 'nanti lanjut')
        ) {
            return false;
        }

        $farewellKeywords = [
            'makasih banyak ilmunya',
            'terima kasih banyak ilmunya',
            'makasih ilmunya',
            'terima kasih ilmunya',
            'udah paham banget',
            'sudah paham banget',
            'cukup untuk hari ini',
            'cukup buat hari ini',
            'sampai ketemu lagi',
            'sampai jumpa di sesi berikutnya',
            'see you next time',
            'selesai untuk hari ini',
            'makasih ya sharingnya',
        ];

        foreach ($farewellKeywords as $keyword) {
            if (str_contains($text, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Detect scheduling intention and proposed time.
     */
    protected function detectSchedulingIntent(string $text): ?array
    {
        if (empty($text)) {
            return null;
        }

        $hasTimeWord = (
            str_contains($text, 'besok') ||
            str_contains($text, 'lusa') ||
            str_contains($text, 'sabtu') ||
            str_contains($text, 'minggu') ||
            str_contains($text, 'senin') ||
            str_contains($text, 'selasa') ||
            str_contains($text, 'rabu') ||
            str_contains($text, 'kamis') ||
            str_contains($text, 'jumat') ||
            str_contains($text, 'nanti jam') ||
            str_contains($text, 'pukul')
        );

        $hasScheduleVerb = (
            str_contains($text, 'jam ') ||
            str_contains($text, 'pukul ') ||
            str_contains($text, 'bisa?') ||
            str_contains($text, 'ya') ||
            str_contains($text, 'oke') ||
            str_contains($text, 'deal') ||
            str_contains($text, 'jadwal') ||
            str_contains($text, 'ketemu')
        );

        if (! ($hasTimeWord && $hasScheduleVerb)) {
            return null;
        }

        // Heuristic time parser for Indonesian
        $hour = 19; // default 19:00
        $minute = 0;

        if (preg_match('/(?:jam|pukul)\s*(\d{1,2})(?:[.:](\d{2}))?/i', $text, $matches)) {
            $hour = (int) $matches[1];
            $minute = isset($matches[2]) ? (int) $matches[2] : 0;
            if (str_contains($text, 'malam') && $hour < 12) {
                $hour += 12;
            } elseif (str_contains($text, 'sore') && $hour < 12) {
                $hour += 12;
            } elseif (str_contains($text, 'siang') && $hour < 12 && $hour <= 5) {
                $hour += 12;
            }
        }

        $targetDate = Carbon::now()->addDay();
        if (str_contains($text, 'lusa')) {
            $targetDate = Carbon::now()->addDays(2);
        } elseif (str_contains($text, 'hari ini') || str_contains($text, 'nanti sore') || str_contains($text, 'nanti malam')) {
            $targetDate = Carbon::now();
        }

        $targetDate->setTime($hour, $minute, 0);

        return [
            'iso' => $targetDate->toIso8601String(),
            'label' => $targetDate->translatedFormat('l, d F Y - H:i').' WIB',
        ];
    }

    /**
     * Detect if user needs guidance / resource recommendation.
     */
    protected function detectResourceRequest(string $text): bool
    {
        if (empty($text)) {
            return false;
        }

        $triggers = [
            'gimana cara',
            'bagaimana cara',
            'bingung cara',
            'maksudnya apa',
            'bisa tolong jelasin',
            'bisa jelasin',
            'ada contohnya',
            'contoh kasus',
            'rekomendasi framework',
            'rumusnya apa',
            'ada tips',
            'kurang ngerti',
            'kurang paham',
        ];

        foreach ($triggers as $t) {
            if (str_contains($text, $t)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Generate concise, high-value learning snippet card based on the active topic.
     */
    protected function generateResourceSnippet(string $dominantSkill, string $userText): array
    {
        $lower = strtolower($dominantSkill.' '.$userText);

        if (str_contains($lower, 'desain') || str_contains($lower, 'figma') || str_contains($lower, 'ui')) {
            return [
                'resource_title' => '📐 Kerangka Auto Layout & 60-30-10 Rule (Figma UI)',
                'resource_content' => "1. Auto Layout: Gunakan Shift + A pada frame teks/ikon, atur 'Hug Contents' untuk tombol adaptif.\n2. Formula 60-30-10: 60% warna dominan latar gelap, 30% warna kartu sekunder, 10% aksen toska/ungu untuk CTA utama.\n3. Whitespace: Berikan kelipatan 8px (8, 16, 24px) untuk ritme visual konsisten.",
            ];
        }

        if (str_contains($lower, 'python') || str_contains($lower, 'coding') || str_contains($lower, 'backend')) {
            return [
                'resource_title' => '🐍 Cheat Sheet: Prinsip DRY & List Comprehension Python',
                'resource_content' => "# Ekstraksi fungsi modular (Don't Repeat Yourself)\ndef process_user_data(items):\n    return [item.strip().capitalize() for item in items if item]\n\n# Tips: Hindari nested loops > 2 level untuk menjaga keterbacaan kode.",
            ];
        }

        if (str_contains($lower, 'jepang') || str_contains($lower, 'japan') || str_contains($lower, 'keigo')) {
            return [
                'resource_title' => '🗾 Rumus Cepat Keigo: Kenjougo vs Sonkeigo',
                'resource_content' => "• Sonkeigo (Hormati Lawan): O + Kata Kerja Masu-stem + ni narimasu (Contoh: Oyomi ni narimasu)\n• Kenjougo (Merendah Diri): O + Kata Kerja Masu-stem + shimasu (Contoh: Omachi shimasu)\n• Kunci: Jangan pernah gunakan Sonkeigo untuk menyebut diri sendiri!",
            ];
        }

        if (str_contains($lower, 'inggris') || str_contains($lower, 'english')) {
            return [
                'resource_title' => '🗣️ Formula Diplomasi: Polite Disagreement & Shadowing',
                'resource_content' => "• Disagreement Sopan: 'I see your point, however, have we considered [alternatif]...'\n• Shadowing: Dengarkan audio penutur asli 1 detik di depan, lalu langsung tirukan ritme dan penekanan suku kata tanpa membaca teks.",
            ];
        }

        return [
            'resource_title' => '💡 Feynman Technique (4 Langkah Penguasaan Keahlian Cepat)',
            'resource_content' => "1. Pilih satu konsep spesifik.\n2. Jelaskan konsep tersebut seolah-olah mengajari anak usia 10 tahun (hindari jargon rumit).\n3. Identifikasi bagian mana yang masih tersendat atau berbelit-belit.\n4. Sederhanakan kembali dengan perumpamaan analogi kehidupan nyata.",
        ];
    }

    /**
     * Advanced AI Co-Pilot Request Handler for Direct Interaction (@ai / @swapbot / Quick Actions)
     */
    protected function handleAiCopilotRequest(string $rawText, string $currentSkill, User $userA, User $userB, string $userATeach, string $userBTeach, array $runningNotes, ?User $caller = null): array
    {
        $cleanPrompt = trim(preg_replace('/^(@ai|@swapbot|!ai)\s*/i', '', $rawText));
        $lowerPrompt = strtolower($cleanPrompt);

        // 1. Intent: JADWAL / SINKRONISASI
        if (str_contains($lowerPrompt, 'jadwal') || str_contains($lowerPrompt, 'schedule') || str_contains($lowerPrompt, 'janji')) {
            $parsedIso = now()->addDay()->setTime(19, 0)->toIso8601String();
            $timeLabel = now()->addDay()->setTime(19, 0)->isoFormat('dddd, D MMMM Y - 19:00').' WIB';
            $msg = "Baik! SwapBot telah menyiapkan jadwal barter belajar untuk {$userA->name} & {$userB->name}. Silakan tinjau dan klik konfirmasi di bawah ini 📅";

            return [
                'phase' => 'PHASE_1_START',
                'action_triggered' => 'SMART_SCHEDULING',
                'should_send_message' => true,
                'should_speak' => true,
                'chat_message' => $msg,
                'message' => $msg,
                'updated_running_notes' => array_values(array_unique(array_merge($runningNotes, [
                    "Rencana jadwal belajar disiapkan oleh AI: {$timeLabel}",
                ]))),
                'ui_component' => [
                    'type' => 'CALENDAR_SYNC_CARD',
                    'payload' => [
                        'scheduled_datetime_iso' => $parsedIso,
                        'formatted_date_time' => $timeLabel,
                        'reminder_minutes_before' => 15,
                        'timezone_user_a' => $userA->timezone ?: 'Asia/Jakarta',
                        'timezone_user_b' => $userB->timezone ?: 'Asia/Jakarta',
                        'topic' => "Sesi Barter Keahlian: {$userATeach} & {$userBTeach}",
                    ],
                ],
            ];
        }

        // 2. Intent: RANGKUM / RINGKAS / CATATAN
        if (str_contains($lowerPrompt, 'rangkum') || str_contains($lowerPrompt, 'ringkas') || str_contains($lowerPrompt, 'catatan') || str_contains($lowerPrompt, 'summary')) {
            $cleanNotes = array_values(array_filter($runningNotes, function ($note) {
                $str = trim((string) $note);

                return ! empty($str) && ! str_starts_with($str, '{') && ! str_contains($str, '"action_triggered"') && ! str_contains($str, '"phase"');
            }));
            $cleanNotes = array_map(function ($note) {
                return ltrim($note, "• \t\n\r\0\x0B");
            }, $cleanNotes);

            $takeaways = array_slice($cleanNotes, -4);
            if (empty($takeaways) || count($takeaways) <= 1) {
                $takeaways = [
                    "Pertukaran keahlian: {$userATeach} ⇄ {$userBTeach}",
                    "Pengenalan konsep fundamental {$userATeach} dan {$userBTeach}",
                    'Studi kasus implementasi praktis dan diskusi dua arah',
                    'Rencana tindak lanjut dan latihan mandiri',
                ];
            }
            $msg = 'Berikut rangkuman intisari belajar yang telah disaring otomatis oleh SwapBot AI. Poin-poin ini telah disimpan ke buku catatan bersama 📝';

            return [
                'phase' => 'PHASE_2_DURING',
                'action_triggered' => 'AI_SUMMARY_NOTE',
                'should_send_message' => true,
                'should_speak' => true,
                'chat_message' => $msg,
                'message' => $msg,
                'updated_running_notes' => $runningNotes,
                'ui_component' => [
                    'type' => 'SUMMARY_AND_COMPLETE_CARD',
                    'payload' => [
                        'final_key_takeaways' => $takeaways,
                        'skill_pair' => "{$userATeach} ⇄ {$userBTeach}",
                        'duration_minutes' => 30,
                    ],
                ],
            ];
        }

        // 3. Intent: KUIS / TANTANGAN LATIHAN 1V1 (AI MIXED CATEGORIES BATTLE)
        if (str_contains($lowerPrompt, 'kuis') || str_contains($lowerPrompt, 'quiz') || str_contains($lowerPrompt, 'soal') || str_contains($lowerPrompt, 'tantang') || str_contains($lowerPrompt, 'battle')) {
            $challenger = ($caller && $caller->id === $userB->id) ? $userB : $userA;
            $opponent = ($challenger->id === $userA->id) ? $userB : $userA;
            $challengerSkill = ($challenger->id === $userA->id) ? ($userATeach ?: 'Keahlian Umum') : ($userBTeach ?: 'Keahlian Umum');
            $opponentSkill = ($challenger->id === $userA->id) ? ($userBTeach ?: 'Keahlian Umum') : ($userATeach ?: 'Keahlian Umum');

            $skillModel = Skill::first();
            $skillId = $skillModel ? $skillModel->id : 1;

            $rounds = $this->generateMixedQuestionsForBattle($challengerSkill, $opponentSkill, $skillId);

            $battle = Battle::create([
                'skill_id' => $skillId,
                'player1_id' => $challenger->id,
                'player2_id' => $opponent->id,
                'tier' => $challenger->xp_tier ?: 50,
                'difficulty' => 'medium',
                'status' => 'pending',
                'player1_score' => 0,
                'player2_score' => 0,
                'xp_pool' => 200,
                'started_at' => now(),
            ]);

            foreach ($rounds as $r) {
                BattleRound::create([
                    'battle_id' => $battle->id,
                    'round_no' => $r['round_no'],
                    'question_id' => $r['question_id'],
                    'time_limit_seconds' => 60,
                    'started_at' => now(),
                ]);
            }

            $invitationMsg = "⚔️ Tantangan Duel 1v1 disiapkan oleh SwapBot AI! Soal kuis mencakup campuran ({$challengerSkill}) & ({$opponentSkill}) dengan batas waktu 60 detik/soal. Kedua user harus menyetujui agar battle dapat dimulai!";

            return [
                'phase' => 'PHASE_2_DURING',
                'action_triggered' => 'AI_BATTLE_CHALLENGE',
                'should_send_message' => true,
                'should_speak' => true,
                'chat_message' => $invitationMsg,
                'message' => $invitationMsg,
                'updated_running_notes' => array_values(array_unique(array_merge($runningNotes, [
                    "Tantangan Battle 1v1 ({$challengerSkill} ⚔️ {$opponentSkill}) disiapkan oleh AI",
                ]))),
                'ui_component' => [
                    'type' => 'BATTLE_CHALLENGE_INVITATION_CARD',
                    'payload' => [
                        'battle_id' => $battle->id,
                        'challenger_id' => $challenger->id,
                        'challenger_name' => $challenger->name,
                        'challenger_avatar' => $challenger->avatar_url ?: $challenger->avatar,
                        'challenger_skill' => $challengerSkill,
                        'opponent_id' => $opponent->id,
                        'opponent_name' => $opponent->name,
                        'opponent_avatar' => $opponent->avatar_url ?: $opponent->avatar,
                        'opponent_skill' => $opponentSkill,
                        'player1_agreed' => false,
                        'player2_agreed' => false,
                        'status' => 'pending',
                        'mixed_categories' => [$challengerSkill, $opponentSkill],
                        'rounds_count' => count($rounds),
                        'rounds' => $rounds,
                        'time_limit_per_round' => 60,
                        'xp_pool' => 200,
                    ],
                ],
            ];
        }

        // 4. Detailed Knowledge Base for Inquiries (e.g. Desain Grafis, Pemrograman, Bahasa, dll.)
        if (str_contains($lowerPrompt, 'desain') || str_contains($lowerPrompt, 'grafis') || str_contains($lowerPrompt, 'canva') || str_contains($lowerPrompt, 'figma')) {
            $topicTitle = '🎨 Panduan Desain Grafis: Konsep & Prinsip Inti';
            $guideContent = "Desain grafis adalah seni visual untuk menyampaikan pesan atau informasi secara komunikatif dan estetis.\n\n"
                ."📌 3 Prinsip Fundamental Desain:\n"
                ."1. Visual Hierarchy: Atur ukuran teks judul, subjudul, dan isi agar mata audiens tahu bagian mana yang harus dibaca lebih dulu.\n"
                ."2. Rule of Whitespace: Berikan ruang kosong yang cukup di sekitar elemen agar desain tampak bersih, elegan, dan tidak sesak.\n"
                ."3. Color Harmony (Aturan 60-30-10): 60% warna dominan latar belakang, 30% warna sekunder untuk kartu/bidang, 10% warna aksen untuk tombol CTA atau sorotan utama.\n\n"
                ."🛠️ Alat yang Direkomendasikan:\n"
                ."• Canva: Cocok untuk pemula & pembuatan konten sosial media kilat.\n"
                ."• Figma: Standar industri untuk UI/UX design dan kolaborasi prototipe digital.\n"
                ."• Adobe Illustrator / Photoshop: Untuk manipulasi foto dan desain vektor profesional.";

            $replyText = 'Halo! Berikut penjelasan lengkap seputar Desain Grafis dari SwapBot AI 🎨:';

            return [
                'phase' => 'PHASE_2_DURING',
                'action_triggered' => 'AI_COPILOT_ADVICE',
                'should_send_message' => true,
                'should_speak' => true,
                'chat_message' => $replyText,
                'message' => $replyText,
                'updated_running_notes' => array_values(array_unique(array_merge($runningNotes, [
                    'Membahas konsep dan prinsip dasar Desain Grafis',
                ]))),
                'ui_component' => [
                    'type' => 'RESOURCE_SNIPPET_CARD',
                    'payload' => [
                        'resource_title' => $topicTitle,
                        'resource_content' => $guideContent,
                    ],
                ],
            ];
        }

        if (str_contains($lowerPrompt, 'coding') || str_contains($lowerPrompt, 'program') || str_contains($lowerPrompt, 'python') || str_contains($lowerPrompt, 'laravel') || str_contains($lowerPrompt, 'javascript')) {
            $topicTitle = '💻 Fundamental Pemrograman & Best Practices';
            $guideContent = "Pemrograman adalah proses menyusun instruksi logis yang dapat dieksekusi oleh komputer untuk menyelesaikan masalah.\n\n"
                ."📌 Kunci Penguasaan Cepat:\n"
                ."1. Logika Algoritma & Struktur Data: Pahami tipe data, percabangan (if/else), dan perulangan (loops) sebelum masuk ke framework.\n"
                ."2. Prinsip DRY (Don't Repeat Yourself): Pecah kode berulang menjadi fungsi modular yang mudah diuji.\n"
                ."3. Debugging Mindset: Biasakan membaca log error dengan teliti dan gunakan print/dd() untuk menginspeksi nilai variabel.";

            $replyText = 'Halo! Berikut ringkasan konsep pemrograman dari SwapBot AI 💻:';

            return [
                'phase' => 'PHASE_2_DURING',
                'action_triggered' => 'AI_COPILOT_ADVICE',
                'should_send_message' => true,
                'should_speak' => true,
                'chat_message' => $replyText,
                'message' => $replyText,
                'updated_running_notes' => array_values(array_unique(array_merge($runningNotes, [
                    'Membahas fondasi logika pemrograman',
                ]))),
                'ui_component' => [
                    'type' => 'RESOURCE_SNIPPET_CARD',
                    'payload' => [
                        'resource_title' => $topicTitle,
                        'resource_content' => $guideContent,
                    ],
                ],
            ];
        }

        if (str_contains($lowerPrompt, 'inggris') || str_contains($lowerPrompt, 'english') || str_contains($lowerPrompt, 'mandarin') || str_contains($lowerPrompt, 'bahasa')) {
            $topicTitle = '🗣️ Metode Efektif Penguasaan Bahasa Asing';
            $guideContent = "Mempelajari bahasa asing paling cepat tercapai melalui metode imersi (kebiasaan aktif) daripada sekadar menghafal grammar.\n\n"
                ."📌 3 Langkah Praktik Harian:\n"
                ."1. Active Shadowing: Dengarkan audio penutur asli dan tirukan intonasinya secara real-time tanpa teks.\n"
                ."2. Spaced Repetition (SRS): Hafalkan 5-10 kosakata baru per hari dalam bentuk kalimat utuh, bukan kata terpisah.\n"
                ."3. Praktek Barter Percakapan: Manfaatkan sesi swap ini untuk berbicara 15 menit tanpa takut salah grammar!";

            $replyText = 'Halo! Berikut kiat belajar bahasa asing dari SwapBot AI 🗣️:';

            return [
                'phase' => 'PHASE_2_DURING',
                'action_triggered' => 'AI_COPILOT_ADVICE',
                'should_send_message' => true,
                'should_speak' => true,
                'chat_message' => $replyText,
                'message' => $replyText,
                'updated_running_notes' => array_values(array_unique(array_merge($runningNotes, [
                    'Membahas metode pembelajaran bahasa aktif',
                ]))),
                'ui_component' => [
                    'type' => 'RESOURCE_SNIPPET_CARD',
                    'payload' => [
                        'resource_title' => $topicTitle,
                        'resource_content' => $guideContent,
                    ],
                ],
            ];
        }

        // 5. Default: TANYA JAWAB / KONSULTASI PEMBELAJARAN
        $topicTitle = ! empty($cleanPrompt) ? 'Jawaban SwapBot: '.Str::limit($cleanPrompt, 35) : "Panduan Belajar: {$currentSkill}";
        $guideContent = "💡 Analisis SwapBot AI untuk {$currentSkill}:\n\n"
            ."1. Konsep Kunci: Fokus pada pemahaman dasar dan alur kerja utama sebelum masuk ke teknik tingkat lanjut.\n"
            ."2. Praktik Berpasangan: Cobalah meminta rekan mendemonstrasikan 1 contoh nyata, lalu kamu mencobanya langsung.\n"
            .'3. Tips Efektif: Catat istilah atau kendala yang ditemui agar bisa dibahas kembali di sesi berikutnya!';

        $replyText = 'Halo! Berikut panduan dan saran belajar dari SwapBot seputar topik ini 🤖:';

        return [
            'phase' => 'PHASE_2_DURING',
            'action_triggered' => 'AI_COPILOT_ADVICE',
            'should_send_message' => true,
            'should_speak' => true,
            'chat_message' => $replyText,
            'message' => $replyText,
            'updated_running_notes' => array_values(array_unique(array_merge($runningNotes, [
                "Konsultasi AI seputar {$currentSkill}",
            ]))),
            'ui_component' => [
                'type' => 'RESOURCE_SNIPPET_CARD',
                'payload' => [
                    'resource_title' => $topicTitle,
                    'resource_content' => $guideContent,
                ],
            ],
        ];
    }

    /**
     * Generate 4 AI-crafted battle questions mixing categories from User A and User B.
     */
    protected function generateMixedQuestionsForBattle(string $skillA, string $skillB, int $skillId = 1): array
    {
        $poolA = $this->getQuestionsPoolForSkill($skillA);
        $poolB = $this->getQuestionsPoolForSkill($skillB);

        $selectedA = array_slice($poolA, 0, 2);
        $selectedB = array_slice($poolB, 0, 2);

        // Mix alternately: Skill A -> Skill B -> Skill A -> Skill B
        $mixed = [
            $selectedA[0] ?? $this->getFallbackQuestion($skillA, 1),
            $selectedB[0] ?? $this->getFallbackQuestion($skillB, 2),
            $selectedA[1] ?? $this->getFallbackQuestion($skillA, 3),
            $selectedB[1] ?? $this->getFallbackQuestion($skillB, 4),
        ];

        $rounds = [];
        foreach ($mixed as $idx => $item) {
            $qHash = hash('sha256', $item['question']);
            $bq = BattleQuestion::firstOrCreate(
                ['question_hash' => $qHash],
                [
                    'skill_id' => $skillId,
                    'question' => $item['question'],
                    'options' => $item['options'],
                    'correct_option' => $item['correct_option'],
                    'points' => 100,
                    'difficulty' => 'medium',
                    'explanation' => $item['explanation'],
                    'source' => 'ai',
                    'status' => 'approved',
                    'ai_model' => 'gemini-1.5-pro',
                    'created_by' => 1,
                ]
            );

            $rounds[] = [
                'round_no' => $idx + 1,
                'question_id' => $bq->id,
                'category' => $item['category'],
                'question' => $item['question'],
                'options' => $item['options'],
                'correct_option' => $item['correct_option'],
                'explanation' => $item['explanation'],
                'time_limit_seconds' => 60,
                'points' => 100,
            ];
        }

        return $rounds;
    }

    /**
     * Specific question pools for various skill domains.
     */
    protected function getQuestionsPoolForSkill(string $skill): array
    {
        $lower = strtolower($skill);

        if (str_contains($lower, 'desain') || str_contains($lower, 'grafis') || str_contains($lower, 'canva') || str_contains($lower, 'figma') || str_contains($lower, 'ui')) {
            return [
                [
                    'category' => 'Desain Grafis Canva',
                    'question' => 'Dalam desain visual Canva, apa fungsi utama dari prinsip Whitespace (ruang kosong)?',
                    'options' => [
                        'Membuat tampilan terlihat kosong dan sepi',
                        'Memberikan ruang bernapas agar hierarki visual elemen utama lebih fokus',
                        'Menghapus teks yang tidak diperlukan',
                        'Mengubah saturasi warna secara otomatis',
                    ],
                    'correct_option' => 1,
                    'explanation' => 'Whitespace berfungsi memberi jeda visual agar mata audiens tertuju pada elemen terpenting tanpa merasa sesak.',
                ],
                [
                    'category' => 'Desain Grafis Canva',
                    'question' => 'Manakah aturan kombinasi proporsi warna standar dalam desain estetis Canva?',
                    'options' => [
                        'Aturan 50-50',
                        'Aturan 25-25-25-25',
                        'Aturan 60-30-10 (Dominan-Sekunder-Aksen)',
                        'Aturan 80-20 tanpa aksen',
                    ],
                    'correct_option' => 2,
                    'explanation' => 'Formula 60-30-10 menjamin keseimbangan: 60% warna dasar, 30% kartu/bidang, 10% aksen CTA penting.',
                ],
                [
                    'category' => 'Desain Grafis Canva',
                    'question' => 'Fitur apakah di Canva/Figma yang digunakan untuk memastikan jarak elemen antar tombol seragam dan adaptif?',
                    'options' => [
                        'Auto Layout / Alignment Spacing',
                        'Drop Shadow',
                        'Gaussian Blur',
                        'Color Picker',
                    ],
                    'correct_option' => 0,
                    'explanation' => 'Auto Layout dan Alignment Spacing menjaga konsistensi jarak padding dan kelipatan 8px.',
                ],
            ];
        }

        if (str_contains($lower, 'inggris') || str_contains($lower, 'english') || str_contains($lower, 'email') || str_contains($lower, 'korespondensi')) {
            return [
                [
                    'category' => 'Bahasa Inggris Bisnis',
                    'question' => 'Dalam korespondensi email resmi berbahasa Inggris, frasa pembuka manakah yang paling tepat untuk menindaklanjuti rapat?',
                    'options' => [
                        'Hey bro, what is the update about the meeting?',
                        'I am writing to follow up on our discussion regarding...',
                        'You must reply to our meeting notes immediately.',
                        'Here is some meeting stuff for you.',
                    ],
                    'correct_option' => 1,
                    'explanation' => "'I am writing to follow up on our discussion regarding...' merupakan standar diplomasi profesional dalam email bisnis.",
                ],
                [
                    'category' => 'Bahasa Inggris Bisnis',
                    'question' => 'Saat ingin menyampaikan ketidaksetujuan secara sopan dalam negosiasi bisnis, ungkapan manakah yang paling profesional?',
                    'options' => [
                        'Your idea is completely wrong.',
                        'No way, that will never work.',
                        'I see your point, however, have we considered the operational risk?',
                        'I do not care about your proposal.',
                    ],
                    'correct_option' => 2,
                    'explanation' => "Menyatakan 'I see your point, however...' mengapresiasi lawan bicara terlebih dahulu sebelum memberikan sudut pandang risiko.",
                ],
                [
                    'category' => 'Bahasa Inggris Bisnis',
                    'question' => "Apa arti dari idiom bisnis populer 'touch base' dalam komunikasi profesional?",
                    'options' => [
                        'Menyentuh pangkalan militer',
                        'Menghubungi rekan secara singkat untuk memperbarui status kabar/proyek',
                        'Membatalkan seluruh janji temu',
                        'Menandatangani kontrak tertutup',
                    ],
                    'correct_option' => 1,
                    'explanation' => "'Touch base' berarti membuat kontak singkat dengan seseorang untuk membicarakan progres atau perkembangan terkini.",
                ],
            ];
        }

        if (str_contains($lower, 'coding') || str_contains($lower, 'program') || str_contains($lower, 'python') || str_contains($lower, 'laravel') || str_contains($lower, 'php') || str_contains($lower, 'javascript')) {
            return [
                [
                    'category' => 'Pemrograman & Logika',
                    'question' => "Dalam prinsip clean code, apa tujuan utama penerapan DRY (Don't Repeat Yourself)?",
                    'options' => [
                        'Menulis kode sebanyak mungkin baris',
                        'Menghindari duplikasi logika dengan membuat fungsi/komponen modular',
                        'Menghapus seluruh file dokumentasi',
                        'Mengulang kode di setiap controller',
                    ],
                    'correct_option' => 1,
                    'explanation' => 'DRY memastikan kode terpusat sehingga mudah dipelihara dan minim risiko bug.',
                ],
                [
                    'category' => 'Pemrograman & Logika',
                    'question' => 'Status HTTP Code manakah yang menandakan bahwa data berhasil dibuat di server (Resource Created)?',
                    'options' => [
                        '200 OK',
                        '201 Created',
                        '400 Bad Request',
                        '404 Not Found',
                    ],
                    'correct_option' => 1,
                    'explanation' => 'HTTP 201 Created digunakan saat entitas baru berhasil disimpan dalam database.',
                ],
            ];
        }

        // Generic / Educational Fallback Pool
        return [
            [
                'category' => $skill ?: 'Metode Belajar Efektif',
                'question' => "Dalam metode Feynman Technique, cara tercepat untuk membuktikan pemahaman materi {$skill} adalah:",
                'options' => [
                    'Menghafal buku teks kata demi kata',
                    'Menjelaskan konsep dengan bahasa sederhana seolah mengajari anak usia 10 tahun',
                    'Menghindari pertanyaan dari rekan belajar',
                    'Membaca diam-diam tanpa mempraktikkan',
                ],
                'correct_option' => 1,
                'explanation' => 'Menyederhanakan konsep tanpa jargon rumit adalah bukti penguasaan materi yang matang.',
            ],
            [
                'category' => $skill ?: 'Prinsip Barter Keahlian',
                'question' => 'Kunci utama efektivitas dalam pertukaran keahlian (SkillSwap) adalah:',
                'options' => [
                    'Satu pihak mendominasi pembicaraan sepanjang waktu',
                    'Keseimbangan waktu dua arah (50:50) dan praktik studi kasus nyata',
                    'Menghindari umpan balik langsung',
                    'Tidak mempersiapkan topik latihan',
                ],
                'correct_option' => 1,
                'explanation' => 'Sesi barter ideal menjaga pembagian porsi belajar yang adil dan langsung mempraktikkan materi.',
            ],
        ];
    }

    /**
     * Fallback single question generator.
     */
    protected function getFallbackQuestion(string $skill, int $index): array
    {
        return [
            'category' => $skill ?: 'Keahlian Umum',
            'question' => "Bagaimana langkah paling terstruktur saat menguasai fondasi {$skill}?",
            'options' => [
                'Langsung mengerjakan proyek besar tanpa memahami dasar',
                'Memahami konsep inti, membuat studi kasus kecil, dan evaluasi berkala',
                'Menunggu orang lain mengerjakan tugas',
                'Menghafal teori tanpa praktik langsung',
            ],
            'correct_option' => 1,
            'explanation' => 'Memulai dari studi kasus kecil dan evaluasi berkala adalah kurva belajar paling optimal.',
        ];
    }
}
