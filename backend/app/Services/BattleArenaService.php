<?php

namespace App\Services;

use App\Models\Battle;
use App\Models\BattleAnswer;
use App\Models\BattleChallenge;
use App\Models\BattleQuestion;
use App\Models\BattleQueue;
use App\Models\BattleRound;
use App\Models\Notification;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkill;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BattleArenaService
{
    public const TIME_LIMIT_SECONDS = 60;

    public const TIME_LIMIT_MS = 60000;

    public const WIN_XP = 65;

    public const DRAW_XP = 33;

    public const LOSE_XP = 0;

    public const DEFAULT_ROUNDS = 3;

    /**
     * Get the authenticated user's active profile skills as a Single Source of Truth
     * shared across Profile, Battle Matchmaking, and Direct Challenge dropdowns.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getUserArenaSkills(User $user): Collection
    {
        $rows = UserSkill::query()
            ->where('user_skills.user_id', $user->id)
            ->where('user_skills.is_active', 1)
            ->join('skills', function ($join): void {
                $join->on('skills.id', '=', 'user_skills.skill_id')
                    ->where('skills.is_active', '=', 1);
            })
            ->leftJoin('skill_categories', 'skill_categories.id', '=', 'skills.category_id')
            ->select([
                'user_skills.id as user_skill_id',
                'skills.id as skill_id',
                'skills.name as skill_name',
                'skill_categories.id as category_id',
                'skill_categories.name as category_name',
                'user_skills.type',
                'user_skills.level as skill_level',
                'user_skills.is_verified',
            ])
            ->orderByRaw("FIELD(user_skills.type, 'teach', 'learn')")
            ->orderByRaw("FIELD(user_skills.level, 'advanced', 'intermediate', 'beginner')")
            ->orderBy('skills.name')
            ->get();

        // Deduplicate per skill_id (keeping priority: teach + highest level) while preserving type list
        return $rows
            ->groupBy('skill_id')
            ->map(function (Collection $group): array {
                $primary = $group->first();
                $categoryName = $primary->category_name ?: 'SkillSwap';
                $levelUpper = strtoupper($primary->skill_level ?: 'BEGINNER');

                return [
                    'user_skill_id' => (int) $primary->user_skill_id,
                    'skill_id' => (int) $primary->skill_id,
                    'skill_name' => $primary->skill_name,
                    'category_id' => $primary->category_id ? (int) $primary->category_id : null,
                    'category_name' => $categoryName,
                    'type' => $primary->type,
                    'types' => $group->pluck('type')->unique()->values()->all(),
                    'skill_level' => $primary->skill_level ?: 'beginner',
                    'is_verified' => (bool) $primary->is_verified,
                    'display_label' => "{$primary->skill_name} • {$categoryName} • Level {$levelUpper}",
                ];
            })
            ->values();
    }

    /**
     * Find community opponents who have the exact same skill_id in their profile (user_skills)
     * and meet the minimum XP requirement (>= 50 XP).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getEligibleOpponents(User $user, int $skillId, bool $strictLevel = false): Collection
    {
        $mySkill = UserSkill::where('user_id', $user->id)
            ->where('skill_id', $skillId)
            ->where('is_active', 1)
            ->orderByRaw("FIELD(level, 'advanced', 'intermediate', 'beginner')")
            ->first();

        if (! $mySkill) {
            return collect();
        }

        $myLevel = $mySkill->level ?: 'beginner';
        $myXp = (int) ($user->xp ?? 0);

        $rows = DB::table('users as u')
            ->join('user_skills as opp_us', function ($join) use ($skillId): void {
                $join->on('opp_us.user_id', '=', 'u.id')
                    ->where('opp_us.skill_id', '=', $skillId)
                    ->where('opp_us.is_active', '=', 1);
            })
            ->where('u.id', '!=', $user->id)
            ->where('u.is_active', 1)
            ->where('u.role', 'user')
            ->where('u.xp', '>=', 50)
            ->when($strictLevel, fn ($q) => $q->where('opp_us.level', $myLevel))
            ->select([
                'u.id',
                'u.name',
                'u.username',
                'u.avatar',
                'u.level as user_level',
                'u.xp',
                'u.xp_tier',
                'u.rating',
                'u.is_online',
                'u.last_seen_at',
                'opp_us.level as skill_level',
                'opp_us.type as skill_type',
            ])
            ->orderByRaw("FIELD(opp_us.type, 'teach', 'learn')")
            ->orderByRaw('CASE WHEN opp_us.level = ? THEN 1 ELSE 0 END DESC', [$myLevel])
            ->orderByDesc('u.is_online')
            ->orderByRaw('ABS(CAST(u.xp AS SIGNED) - ?) ASC', [$myXp])
            ->orderByDesc('u.xp')
            ->get()
            ->unique('id')
            ->take(30)
            ->values();

        return $rows->map(function ($row) use ($myLevel): array {
            return [
                'id' => (int) $row->id,
                'name' => $row->name,
                'username' => $row->username,
                'avatar' => $row->avatar,
                'level' => (int) ($row->user_level ?? 1),
                'xp' => (int) ($row->xp ?? 0),
                'xp_tier' => (int) ($row->xp_tier ?? 50),
                'rating' => (float) ($row->rating ?? 5.0),
                'is_online' => (bool) $row->is_online,
                'skill_level' => $row->skill_level ?: 'beginner',
                'skill_type' => $row->skill_type ?: 'teach',
                'is_same_skill_level' => ($row->skill_level === $myLevel),
            ];
        });
    }

    /**
     * Join Smart Matchmaking queue with optional AI Bot fallback if timeout occurs.
     *
     * @return array<string, mixed>
     */
    public function joinMatchmaking(User $user, int $skillId, string $platform = 'web', bool $allowBotFallback = false): array
    {
        if (! $user->canBattle()) {
            throw ValidationException::withMessages([
                'xp' => ['Level XP belum mencukupi! Minimal 50 XP (Tier 50) untuk mengikuti Battle Arena 1v1.'],
            ]);
        }

        $mySkill = UserSkill::where('user_id', $user->id)
            ->where('skill_id', $skillId)
            ->where('is_active', 1)
            ->orderByRaw("FIELD(level, 'advanced', 'intermediate', 'beginner')")
            ->first();

        if (! $mySkill) {
            throw ValidationException::withMessages([
                'skill_id' => ['Skill harus ditambahkan ke profil kamu terlebih dahulu sebelum berduel.'],
            ]);
        }

        $skillLevel = $mySkill->level ?: 'beginner';
        $safeTier = max(50, ((int) floor(((int) $user->xp) / 50)) * 50);

        return DB::transaction(function () use ($user, $skillId, $skillLevel, $safeTier, $platform, $allowBotFallback): array {
            // Mark expired queues
            BattleQueue::where('status', 'waiting')
                ->where('expires_at', '<=', now())
                ->update(['status' => 'expired']);

            // Search active human opponent in queue (prioritize exact skill_level, then xp_tier)
            $opponentQueue = BattleQueue::where('skill_id', $skillId)
                ->where('status', 'waiting')
                ->where('user_id', '!=', $user->id)
                ->where('expires_at', '>', now())
                ->orderByRaw('CASE WHEN skill_level = ? THEN 1 ELSE 0 END DESC', [$skillLevel])
                ->orderByRaw('ABS(CAST(xp_tier AS SIGNED) - ?) ASC', [$safeTier])
                ->oldest('joined_at')
                ->lockForUpdate()
                ->first();

            if ($opponentQueue) {
                $opponent = User::findOrFail($opponentQueue->user_id);

                $battle = $this->createOngoingBattle(
                    skillId: $skillId,
                    skillLevel: $skillLevel,
                    player1: $user,
                    player2: $opponent,
                    source: 'matchmaking',
                    isBotMatch: false
                );

                BattleQueue::where('user_id', $user->id)
                    ->where('status', 'waiting')
                    ->update([
                        'status' => 'matched',
                        'matched_battle_id' => $battle->id,
                    ]);

                $opponentQueue->update([
                    'status' => 'matched',
                    'matched_battle_id' => $battle->id,
                ]);

                return [
                    'status' => 'matched',
                    'message' => 'Lawan ditemukan! Battle Arena 1v1 dimulai.',
                    'battle' => $this->formatBattlePayload($battle, $user),
                ];
            }

            if ($allowBotFallback) {
                BattleQueue::where('user_id', $user->id)
                    ->where('status', 'waiting')
                    ->update(['status' => 'expired']);

                $battle = $this->createOngoingBattle(
                    skillId: $skillId,
                    skillLevel: $skillLevel,
                    player1: $user,
                    player2: null,
                    source: 'bot_fallback',
                    isBotMatch: true
                );

                return [
                    'status' => 'matched',
                    'is_bot_match' => true,
                    'message' => 'Tidak ada lawan online saat ini. AI Master Bot siap bertanding!',
                    'battle' => $this->formatBattlePayload($battle, $user),
                ];
            }

            // Enqueue user (cancel previous open waiting entries first)
            BattleQueue::where('user_id', $user->id)
                ->where('status', 'waiting')
                ->update(['status' => 'cancelled']);

            $queue = BattleQueue::create([
                'user_id' => $user->id,
                'skill_id' => $skillId,
                'skill_level' => $skillLevel,
                'xp_tier' => $safeTier,
                'platform' => in_array($platform, ['web', 'mobile'], true) ? $platform : 'web',
                'status' => 'waiting',
                'joined_at' => now(),
                'expires_at' => now()->addSeconds(30),
            ]);

            return [
                'status' => 'queued',
                'message' => 'Sedang mencari lawan dengan skill & level seimbang...',
                'queue' => $queue,
            ];
        });
    }

    /**
     * Send a direct duel challenge to an eligible opponent and notify Web Bell & Mobile.
     */
    public function sendDirectChallenge(User $challenger, int $opponentId, int $skillId, string $platform = 'web'): BattleChallenge
    {
        if (! $challenger->canBattle()) {
            throw ValidationException::withMessages([
                'xp' => ['Minimal 50 XP untuk mengirim tantangan duel 1v1.'],
            ]);
        }

        if ($challenger->id === $opponentId) {
            throw ValidationException::withMessages([
                'opponent_id' => ['Tidak bisa menantang diri sendiri.'],
            ]);
        }

        $mySkill = UserSkill::where('user_id', $challenger->id)
            ->where('skill_id', $skillId)
            ->where('is_active', 1)
            ->first();

        if (! $mySkill) {
            throw ValidationException::withMessages([
                'skill_id' => ['Skill yang dipilih harus ada di profilmu terlebih dahulu.'],
            ]);
        }

        $opponent = User::where('id', $opponentId)->where('is_active', 1)->firstOrFail();
        if (! $opponent->canBattle()) {
            throw ValidationException::withMessages([
                'opponent_id' => ['Calon lawan belum mencapai syarat minimum 50 XP.'],
            ]);
        }

        $oppHasSkill = UserSkill::where('user_id', $opponent->id)
            ->where('skill_id', $skillId)
            ->where('is_active', 1)
            ->exists();

        if (! $oppHasSkill) {
            throw ValidationException::withMessages([
                'opponent_id' => ['Calon lawan belum memiliki skill ini di profilnya.'],
            ]);
        }

        $skill = Skill::findOrFail($skillId);

        return DB::transaction(function () use ($challenger, $opponent, $skill, $mySkill, $platform): BattleChallenge {
            // Expire stale pending challenges
            BattleChallenge::where('status', 'pending')
                ->where('expires_at', '<=', now())
                ->update(['status' => 'expired']);

            $challenge = BattleChallenge::create([
                'challenger_id' => $challenger->id,
                'opponent_id' => $opponent->id,
                'skill_id' => $skill->id,
                'skill_level' => $mySkill->level ?: 'beginner',
                'platform' => in_array($platform, ['web', 'mobile'], true) ? $platform : 'web',
                'status' => 'pending',
                'expires_at' => now()->addMinutes(5),
            ]);

            Notification::create([
                'user_id' => $opponent->id,
                'type' => 'battle_challenge',
                'title' => 'Tantangan Duel 1v1 Masuk! ⚔️',
                'body' => "{$challenger->name} menantangmu berduel pada keahlian {$skill->name} (Hadiah 65 XP).",
                'reference_type' => 'battle_challenge',
                'reference_id' => $challenge->id,
                'action_url' => route('user.battle', ['challenge_id' => $challenge->id], false),
                'is_read' => 0,
            ]);

            return $challenge->load(['challenger', 'opponent', 'skill']);
        });
    }

    /**
     * Accept or decline a direct challenge.
     *
     * @return array<string, mixed>
     */
    public function respondDirectChallenge(User $user, int $challengeId, string $action): array
    {
        return DB::transaction(function () use ($user, $challengeId, $action): array {
            $challenge = BattleChallenge::with(['challenger', 'opponent', 'skill'])
                ->lockForUpdate()
                ->findOrFail($challengeId);

            if ((int) $challenge->opponent_id !== (int) $user->id) {
                throw ValidationException::withMessages([
                    'challenge_id' => ['Tantangan ini bukan ditujukan untuk akun kamu.'],
                ]);
            }

            if ($challenge->status === 'accepted' && $challenge->battle_id) {
                $existingBattle = Battle::findOrFail($challenge->battle_id);

                return [
                    'status' => 'accepted',
                    'message' => 'Duel sudah dimulai.',
                    'challenge' => $challenge,
                    'battle' => $this->formatBattlePayload($existingBattle, $user),
                ];
            }

            if ($challenge->status !== 'pending' || ($challenge->expires_at && $challenge->expires_at->isPast())) {
                if ($challenge->status === 'pending') {
                    $challenge->update(['status' => 'expired', 'responded_at' => now()]);
                }

                throw ValidationException::withMessages([
                    'challenge_id' => ['Tantangan duel sudah kedaluwarsa atau tidak lagi aktif.'],
                ]);
            }

            if ($action === 'decline') {
                $challenge->update([
                    'status' => 'declined',
                    'responded_at' => now(),
                ]);

                Notification::create([
                    'user_id' => $challenge->challenger_id,
                    'type' => 'battle_challenge_declined',
                    'title' => 'Tantangan Duel Ditolak',
                    'body' => "{$user->name} menolak tantangan duel {$challenge->skill?->name}.",
                    'reference_type' => 'battle_challenge',
                    'reference_id' => $challenge->id,
                    'is_read' => 0,
                ]);

                return [
                    'status' => 'declined',
                    'message' => 'Tantangan duel berhasil ditolak.',
                    'challenge' => $challenge->fresh(['challenger', 'opponent', 'skill']),
                ];
            }

            // Accept -> Create Ongoing 1v1 Battle immediately
            $battle = $this->createOngoingBattle(
                skillId: (int) $challenge->skill_id,
                skillLevel: $challenge->skill_level ?: 'beginner',
                player1: $challenge->challenger,
                player2: $user,
                source: 'direct_challenge',
                isBotMatch: false
            );

            $challenge->update([
                'status' => 'accepted',
                'battle_id' => $battle->id,
                'responded_at' => now(),
            ]);

            Notification::create([
                'user_id' => $challenge->challenger_id,
                'type' => 'battle_challenge_accepted',
                'title' => 'Tantangan Duel Diterima! ⚡',
                'body' => "{$user->name} menerima tantangan duel {$challenge->skill?->name}. Arena 1v1 telah dibuka!",
                'reference_type' => 'battle',
                'reference_id' => $battle->id,
                'action_url' => route('user.battle', ['battle_id' => $battle->id], false),
                'is_read' => 0,
            ]);

            return [
                'status' => 'accepted',
                'message' => 'Tantangan diterima! Battle Arena 1v1 dimulai.',
                'challenge' => $challenge->fresh(['challenger', 'opponent', 'skill']),
                'battle' => $this->formatBattlePayload($battle, $user),
            ];
        });
    }

    /**
     * Submit an answer for a round (millisecond precision 0..60000ms).
     * Automatically marks wrong & 60000ms when timed out.
     *
     * @return array<string, mixed>
     */
    public function submitAnswer(
        User $user,
        int $battleId,
        int $roundNo,
        ?int $chosenOption,
        int $clientTimeMs = 0,
        bool $isTimeout = false
    ): array {
        return DB::transaction(function () use ($user, $battleId, $roundNo, $chosenOption, $clientTimeMs, $isTimeout): array {
            $battle = Battle::with(['player1', 'player2', 'skill', 'rounds.question'])
                ->lockForUpdate()
                ->findOrFail($battleId);

            if ((int) $battle->player1_id !== (int) $user->id && (int) $battle->player2_id !== (int) $user->id) {
                throw ValidationException::withMessages([
                    'battle_id' => ['Kamu bukan peserta dalam duel ini.'],
                ]);
            }

            if (in_array($battle->status, ['completed', 'finished', 'abandoned', 'cancelled'], true)) {
                return [
                    'already_finished' => true,
                    'battle' => $this->formatBattlePayload($battle, $user),
                ];
            }

            $round = BattleRound::where('battle_id', $battle->id)
                ->where('round_no', $roundNo)
                ->with('question')
                ->lockForUpdate()
                ->firstOrFail();

            $question = $round->question;
            $limitMs = ((int) ($round->time_limit_seconds ?: self::TIME_LIMIT_SECONDS)) * 1000;

            // Compute elapsed ms from server timestamp when available, clamped to 0..limitMs
            $serverElapsedMs = $round->question_started_at
                ? max(0, (int) $round->question_started_at->diffInMilliseconds(now()))
                : $clientTimeMs;

            // Use the minimum realistic latency or server elapsed (prevent client clock tampering)
            $effectiveMs = $clientTimeMs > 0
                ? min($limitMs, max(100, min($clientTimeMs, $serverElapsedMs + 1500)))
                : min($limitMs, $serverElapsedMs);

            $timedOut = $isTimeout || $chosenOption === null || $serverElapsedMs >= ($limitMs + 2000);
            if ($timedOut) {
                $effectiveMs = $limitMs;
                $chosenOption = null;
            }

            $isCorrect = ! $timedOut && ((int) $chosenOption === (int) $question->correct_option);
            $pointsEarned = $isCorrect ? (100 + (int) round(100 * (($limitMs - $effectiveMs) / max(1, $limitMs)))) : 0;

            $alreadyAnsweredRound = BattleAnswer::where('battle_id', $battle->id)
                ->where('user_id', $user->id)
                ->where('round_no', $roundNo)
                ->exists();

            BattleAnswer::updateOrCreate(
                [
                    'battle_id' => $battle->id,
                    'question_id' => $question->id,
                    'user_id' => $user->id,
                ],
                [
                    'round_no' => $roundNo,
                    'chosen_option' => $chosenOption,
                    'is_correct' => $isCorrect ? 1 : 0,
                    'is_timeout' => $timedOut ? 1 : 0,
                    'points_earned' => $pointsEarned,
                    'time_taken_ms' => $effectiveMs,
                    'response_time_ms' => $effectiveMs,
                    'answered_at' => now(),
                ]
            );

            // Simulate deterministic AI Bot answer once per round if bot match
            if ($battle->is_bot_match && ! $alreadyAnsweredRound) {
                $this->recordBotRoundSimulation($battle, $roundNo);
            }

            // Recompute player totals
            $this->syncPlayerAggregateStats($battle);

            $totalRounds = max(1, (int) ($battle->total_rounds ?: $battle->rounds->count()));
            $expectedAnswersPerRound = $battle->is_bot_match ? 1 : 2;
            $answersInRound = BattleAnswer::where('battle_id', $battle->id)
                ->where('round_no', $roundNo)
                ->count();

            $userAnsweredCount = BattleAnswer::where('battle_id', $battle->id)
                ->where('user_id', $user->id)
                ->count();

            // Advance round pointer when current round is completed by participants (or user in async fallback)
            if ($roundNo === (int) $battle->current_round_no && $roundNo < $totalRounds && $answersInRound >= $expectedAnswersPerRound) {
                BattleRound::where('battle_id', $battle->id)
                    ->where('round_no', $roundNo + 1)
                    ->whereNull('question_started_at')
                    ->update(['question_started_at' => now()]);

                $battle->update(['current_round_no' => $roundNo + 1]);
            }

            $totalRequiredAnswers = $totalRounds * $expectedAnswersPerRound;
            $totalSubmittedAnswers = BattleAnswer::where('battle_id', $battle->id)->count();

            if ($totalSubmittedAnswers >= $totalRequiredAnswers) {
                $battle = $this->finalizeBattle($battle->fresh(['player1', 'player2', 'skill', 'rounds.question']));
            } else {
                $battle = $battle->fresh(['player1', 'player2', 'skill', 'rounds.question', 'answers']);
            }

            $waitingOpponent = ! $battle->is_bot_match
                && ! in_array($battle->status, ['completed', 'finished'], true)
                && $userAnsweredCount >= $totalRounds;

            return [
                'is_correct' => $isCorrect,
                'is_timeout' => $timedOut,
                'correct_option' => (int) $question->correct_option,
                'response_time_ms' => $effectiveMs,
                'points_earned' => $pointsEarned,
                'explanation' => $question->explanation,
                'waiting_opponent' => $waitingOpponent,
                'battle' => $this->formatBattlePayload($battle, $user),
            ];
        });
    }

    /**
     * Evaluate battle outcome strictly by:
     * Priority 1: Highest total_correct
     * Priority 2 (Tie-breaker): Fastest total_time_ms
     * XP Distribution: Win = 65 XP, Draw = 33 XP each (32.5 rounded), Lose = 0 XP.
     */
    public function finalizeBattle(Battle $battle): Battle
    {
        if (in_array($battle->status, ['completed', 'finished'], true) && $battle->finished_at !== null) {
            return $battle;
        }

        $stats = BattleAnswer::where('battle_id', $battle->id)
            ->select([
                'user_id',
                DB::raw('SUM(CASE WHEN is_correct = 1 THEN 1 ELSE 0 END) as total_correct'),
                DB::raw('SUM(COALESCE(response_time_ms, time_taken_ms, 60000)) as total_time_ms'),
                DB::raw('SUM(points_earned) as total_points'),
            ])
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $totalRounds = max(1, (int) ($battle->total_rounds ?: $battle->rounds()->count() ?: self::DEFAULT_ROUNDS));
        $maxPenaltyMs = $totalRounds * self::TIME_LIMIT_MS;

        $p1Stats = $stats->get($battle->player1_id);
        $p1Correct = (int) ($p1Stats->total_correct ?? 0);
        $p1TimeMs = (int) ($p1Stats->total_time_ms ?? $maxPenaltyMs);
        $p1Score = (int) ($p1Stats->total_points ?? ($p1Correct * 100));

        if ($battle->is_bot_match) {
            $p2Correct = (int) ($battle->player2_correct ?? 0);
            $p2TimeMs = (int) ($battle->player2_total_time_ms ?: $maxPenaltyMs);
            $p2Score = (int) ($battle->player2_score ?? ($p2Correct * 100));
        } else {
            $p2Stats = $stats->get($battle->player2_id);
            $p2Correct = (int) ($p2Stats->total_correct ?? 0);
            $p2TimeMs = (int) ($p2Stats->total_time_ms ?? $maxPenaltyMs);
            $p2Score = (int) ($p2Stats->total_points ?? ($p2Correct * 100));
        }

        $winnerId = null;
        $isDraw = false;
        $result = 'draw';
        $p1Xp = self::LOSE_XP;
        $p2Xp = self::LOSE_XP;

        if ($p1Correct > $p2Correct) {
            $winnerId = $battle->player1_id;
            $result = 'player1';
            $p1Xp = self::WIN_XP;
        } elseif ($p2Correct > $p1Correct) {
            $winnerId = $battle->player2_id; // null when bot wins
            $result = 'player2';
            $p2Xp = $battle->is_bot_match ? 0 : self::WIN_XP;
        } else {
            // Tie-breaker: lowest total_time_ms wins
            if ($p1TimeMs < $p2TimeMs) {
                $winnerId = $battle->player1_id;
                $result = 'player1';
                $p1Xp = self::WIN_XP;
            } elseif ($p2TimeMs < $p1TimeMs) {
                $winnerId = $battle->player2_id;
                $result = 'player2';
                $p2Xp = $battle->is_bot_match ? 0 : self::WIN_XP;
            } else {
                $isDraw = true;
                $result = 'draw';
                $p1Xp = self::DRAW_XP;
                $p2Xp = $battle->is_bot_match ? 0 : self::DRAW_XP;
            }
        }

        $battle->update([
            'status' => 'completed',
            'winner_id' => $winnerId,
            'is_draw' => $isDraw,
            'result' => $result,
            'player1_score' => $p1Score,
            'player2_score' => $p2Score,
            'player1_correct' => $p1Correct,
            'player2_correct' => $p2Correct,
            'player1_total_time_ms' => $p1TimeMs,
            'player2_total_time_ms' => $p2TimeMs,
            'player1_xp_gain' => $p1Xp,
            'player2_xp_gain' => $p2Xp,
            'finished_at' => now(),
        ]);

        if ($p1Xp > 0 && $battle->player1) {
            $battle->player1->addXp($p1Xp, $isDraw ? 'battle_draw' : 'battle_win', 'battle', $battle->id);
        }
        if ($battle->player1) {
            $battle->player1->recordSwapActivity();
        }

        if ($p2Xp > 0 && $battle->player2 && ! $battle->is_bot_match) {
            $battle->player2->addXp($p2Xp, $isDraw ? 'battle_draw' : 'battle_win', 'battle', $battle->id);
        }
        if ($battle->player2 && ! $battle->is_bot_match) {
            $battle->player2->recordSwapActivity();
        }

        return $battle->fresh(['player1', 'player2', 'skill', 'winner', 'rounds.question', 'answers']);
    }

    /**
     * Format battle payload consistently with server-side reconnect timer (`remaining_ms`).
     *
     * @return array<string, mixed>
     */
    public function formatBattlePayload(Battle $battle, User $viewer): array
    {
        $battle->loadMissing(['player1', 'player2', 'skill.category', 'winner', 'rounds.question', 'answers']);

        $currentRoundNo = (int) ($battle->current_round_no ?: 1);
        $currentRound = $battle->rounds->firstWhere('round_no', $currentRoundNo) ?? $battle->rounds->first();

        $remainingMs = self::TIME_LIMIT_MS;
        if ($currentRound) {
            $limitMs = ((int) ($currentRound->time_limit_seconds ?: self::TIME_LIMIT_SECONDS)) * 1000;
            if ($currentRound->question_started_at) {
                $elapsed = max(0, (int) $currentRound->question_started_at->diffInMilliseconds(now()));
                $remainingMs = max(0, $limitMs - $elapsed);
            } else {
                $remainingMs = $limitMs;
            }
        }

        $viewerAnswers = $battle->answers->where('user_id', $viewer->id)->sortBy('round_no')->values();
        $totalRounds = max(1, (int) ($battle->total_rounds ?: $battle->rounds->count()));
        $viewerFinished = $viewerAnswers->count() >= $totalRounds;
        $isFinished = in_array($battle->status, ['completed', 'finished'], true);

        $levelUpNotif = $isFinished ? Notification::where('user_id', $viewer->id)
            ->where('type', 'level_up')
            ->where('is_read', 0)
            ->latest('id')
            ->first() : null;

        return [
            'id' => $battle->id,
            'skill_id' => $battle->skill_id,
            'skill' => $battle->skill,
            'skill_level' => $battle->skill_level ?? 'beginner',
            'source' => $battle->source ?? 'matchmaking',
            'is_bot_match' => (bool) $battle->is_bot_match,
            'status' => $battle->status,
            'is_finished' => $isFinished,
            'is_draw' => (bool) $battle->is_draw,
            'result' => $battle->result,
            'winner_id' => $battle->winner_id,
            'winner' => $battle->winner,
            'player1_id' => $battle->player1_id,
            'player2_id' => $battle->player2_id,
            'player1' => $battle->player1,
            'player2' => $battle->is_bot_match
                ? [
                    'id' => null,
                    'name' => 'SwapBot AI Rival',
                    'level' => max(1, ($battle->player1?->level ?? 1)),
                    'xp' => 150,
                    'avatar' => 'https://ui-avatars.com/api/?name=AI+Bot&background=7c5cff&color=fff',
                ]
                : $battle->player2,
            'current_round_no' => $currentRoundNo,
            'total_rounds' => $totalRounds,
            'remaining_ms' => $remainingMs,
            'server_time' => now()->toIso8601String(),
            'waiting_opponent' => ! $battle->is_bot_match && ! $isFinished && $viewerFinished,
            'player1_correct' => (int) ($battle->player1_correct ?? 0),
            'player2_correct' => (int) ($battle->player2_correct ?? 0),
            'player1_total_time_ms' => (int) ($battle->player1_total_time_ms ?? 0),
            'player2_total_time_ms' => (int) ($battle->player2_total_time_ms ?? 0),
            'player1_score' => (int) ($battle->player1_score ?? 0),
            'player2_score' => (int) ($battle->player2_score ?? 0),
            'player1_xp_gain' => (int) ($battle->player1_xp_gain ?? 0),
            'player2_xp_gain' => (int) ($battle->player2_xp_gain ?? 0),
            'level_up' => $levelUpNotif ? [
                'notification_id' => $levelUpNotif->id,
                'new_level' => (int) ($levelUpNotif->reference_id ?: ($viewer->level ?? 1)),
                'bonus_xp' => 50,
                'title' => $levelUpNotif->title,
                'body' => $levelUpNotif->body,
            ] : null,
            'rounds' => $battle->rounds->map(function (BattleRound $r): array {
                $q = $r->question;
                $opts = is_array($q?->options) ? $q->options : json_decode($q?->options ?? '[]', true);

                return [
                    'id' => $r->round_no,
                    'round_no' => $r->round_no,
                    'question_id' => $r->question_id,
                    'question' => $q?->question ?? '',
                    'options' => array_slice(is_array($opts) ? $opts : [], 0, 4),
                    'correct_option' => (int) ($q?->correct_option ?? 0),
                    'explanation' => $q?->explanation ?? '',
                    'time_limit_seconds' => (int) ($r->time_limit_seconds ?: self::TIME_LIMIT_SECONDS),
                    'question_started_at' => $r->question_started_at?->toIso8601String(),
                ];
            })->values(),
            'viewer_answered_rounds' => $viewerAnswers->pluck('round_no')->values(),
        ];
    }

    /**
     * Create an ongoing battle and populate 3 AI/approved questions with 60s limit.
     */
    protected function createOngoingBattle(
        int $skillId,
        string $skillLevel,
        User $player1,
        ?User $player2,
        string $source,
        bool $isBotMatch
    ): Battle {
        $skill = Skill::with('category')->findOrFail($skillId);
        $tier = max(50, ((int) floor(((int) ($player1->xp ?? 50)) / 50)) * 50);

        $battle = Battle::create([
            'skill_id' => $skillId,
            'skill_level' => $skillLevel,
            'source' => $source,
            'player1_id' => $player1->id,
            'player2_id' => $player2?->id,
            'is_bot_match' => $isBotMatch,
            'tier' => $tier,
            'difficulty' => $skillLevel === 'advanced' ? 'hard' : ($skillLevel === 'intermediate' ? 'medium' : 'easy'),
            'status' => 'ongoing',
            'current_round_no' => 1,
            'total_rounds' => self::DEFAULT_ROUNDS,
            'player1_score' => 0,
            'player2_score' => 0,
            'xp_pool' => self::WIN_XP,
            'started_at' => now(),
        ]);

        $questions = $this->pickOrGenerateQuestions($skill, $skillLevel, self::DEFAULT_ROUNDS);

        foreach ($questions as $idx => $q) {
            $roundNo = $idx + 1;
            BattleRound::create([
                'battle_id' => $battle->id,
                'round_no' => $roundNo,
                'question_id' => $q->id,
                'time_limit_seconds' => self::TIME_LIMIT_SECONDS,
                'started_at' => now(),
                'question_started_at' => $roundNo === 1 ? now() : null,
            ]);
        }

        return $battle->fresh(['player1', 'player2', 'skill', 'rounds.question']);
    }

    /**
     * Pick approved questions matching skill_id + skill_level, generating missing AI questions via PracticeQuestionBank.
     *
     * @return Collection<int, BattleQuestion>
     */
    protected function pickOrGenerateQuestions(Skill $skill, string $skillLevel, int $count): Collection
    {
        $questions = BattleQuestion::where('skill_id', $skill->id)
            ->where('status', 'approved')
            ->where('skill_level', $skillLevel)
            ->inRandomOrder()
            ->limit($count)
            ->get()
            ->filter(fn (BattleQuestion $q) => is_array($q->options) && count($q->options) === 4)
            ->values();

        if ($questions->count() < $count) {
            $more = BattleQuestion::where('skill_id', $skill->id)
                ->where('status', 'approved')
                ->whereNotIn('id', $questions->pluck('id'))
                ->inRandomOrder()
                ->limit($count - $questions->count())
                ->get()
                ->filter(fn (BattleQuestion $q) => is_array($q->options) && count($q->options) === 4);

            $questions = $questions->merge($more)->values();
        }

        if ($questions->count() < $count) {
            $needed = $count - $questions->count();
            $generated = PracticeQuestionBank::getQuestions($skill->name, $skill->category?->name, $needed + 3);
            $diff = $skillLevel === 'advanced' ? 'hard' : ($skillLevel === 'intermediate' ? 'medium' : 'easy');

            foreach ($generated as $item) {
                if ($questions->count() >= $count) {
                    break;
                }
                $opts = array_values(array_slice($item['options'] ?? [], 0, 4));
                if (count($opts) !== 4) {
                    continue;
                }

                $qText = $item['question'];
                $hash = hash('sha256', $qText);

                $existing = BattleQuestion::where('skill_id', $skill->id)
                    ->where('question_hash', $hash)
                    ->first();

                if (! $existing) {
                    $existing = BattleQuestion::create([
                        'skill_id' => $skill->id,
                        'skill_level' => $skillLevel,
                        'question' => $qText,
                        'options' => $opts,
                        'correct_option' => max(0, min(3, (int) ($item['correct_option'] ?? 0))),
                        'points' => 100,
                        'difficulty' => $diff,
                        'explanation' => $item['explanation'] ?? null,
                        'source' => 'ai',
                        'status' => 'approved',
                    ]);
                }

                if (! $questions->contains('id', $existing->id)) {
                    $questions->push($existing);
                }
            }
        }

        return $questions->take($count)->values();
    }

    /**
     * Simulate realistic AI Bot answer per round (stored directly on battle row).
     */
    protected function recordBotRoundSimulation(Battle $battle, int $roundNo): void
    {
        // Avoid double-counting if user already submitted this round previously
        $existingCount = BattleAnswer::where('battle_id', $battle->id)
            ->where('user_id', $battle->player1_id)
            ->count();

        if ($existingCount > $roundNo) {
            return;
        }

        $accuracyChance = match ($battle->skill_level) {
            'advanced' => 80,
            'intermediate' => 70,
            default => 60,
        };
        $botCorrect = random_int(1, 100) <= $accuracyChance;
        $botTimeMs = random_int(5500, 19500);

        $battle->player2_correct = min((int) ($battle->total_rounds ?: 3), (int) $battle->player2_correct + ($botCorrect ? 1 : 0));
        $battle->player2_total_time_ms = (int) $battle->player2_total_time_ms + $botTimeMs;
        if ($botCorrect) {
            $battle->player2_score = (int) $battle->player2_score + 100 + (int) round(100 * ((60000 - $botTimeMs) / 60000));
        }
        $battle->save();
    }

    /**
     * Sync player1 and player2 live correct count & total response ms onto battles table.
     */
    protected function syncPlayerAggregateStats(Battle $battle): void
    {
        $rows = BattleAnswer::where('battle_id', $battle->id)
            ->select([
                'user_id',
                DB::raw('SUM(CASE WHEN is_correct = 1 THEN 1 ELSE 0 END) as total_correct'),
                DB::raw('SUM(COALESCE(response_time_ms, time_taken_ms, 60000)) as total_time_ms'),
                DB::raw('SUM(points_earned) as total_points'),
            ])
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $p1 = $rows->get($battle->player1_id);
        $updates = [
            'player1_correct' => (int) ($p1->total_correct ?? 0),
            'player1_total_time_ms' => (int) ($p1->total_time_ms ?? 0),
            'player1_score' => (int) ($p1->total_points ?? 0),
        ];

        if (! $battle->is_bot_match && $battle->player2_id) {
            $p2 = $rows->get($battle->player2_id);
            $updates['player2_correct'] = (int) ($p2->total_correct ?? 0);
            $updates['player2_total_time_ms'] = (int) ($p2->total_time_ms ?? 0);
            $updates['player2_score'] = (int) ($p2->total_points ?? 0);
        }

        $battle->update($updates);
    }
}
