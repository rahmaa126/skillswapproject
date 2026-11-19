<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\SwapSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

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
            $takeaways = array_slice($updatedRunningNotes, -4);
            if (empty($takeaways)) {
                $takeaways = [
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
            $body = trim($msg->body ?? '');
            if (strlen($body) < 15 || in_array($msg->type, ['image', 'video_call'], true)) {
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
                $formattedNote = '• '.ltrim($snippet, '•- ');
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
}
