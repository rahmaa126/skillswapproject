<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\Battle;
use App\Models\BattleAnswer;
use App\Models\BattleQuestion;
use App\Models\BattleQueue;
use App\Models\BattleRound;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BattleController extends Controller
{
    /**
     * Join 1v1 matchmaking queue.
     */
    public function joinQueue(Request $request): JsonResponse
    {
        $user = $request->user();

        // Syarat bisnis: Hanya user dengan xp_tier >= 50 yang boleh battle
        if (! $user->canBattle()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Level XP belum mencukupi! Minimal XP Tier 50 (50 XP) untuk membuka fitur 1v1 Battle Arena.',
            ], 403);
        }

        $validated = $request->validate([
            'skill_id' => 'required|exists:skills,id',
        ]);

        $skillId = $validated['skill_id'];
        $tier = $user->xp_tier;

        // Cek apakah ada lawan dengan skill sama dan tier sama di antrean
        $opponentInQueue = BattleQueue::where('skill_id', $skillId)
            ->where('tier', $tier)
            ->where('user_id', '!=', $user->id)
            ->oldest('joined_at')
            ->first();

        if ($opponentInQueue) {
            // Match found! Create Battle!
            $opponent = User::findOrFail($opponentInQueue->user_id);

            $battle = DB::transaction(function () use ($user, $opponent, $skillId, $tier) {
                // Remove from queue
                BattleQueue::whereIn('user_id', [$user->id, $opponent->id])->delete();

                // Rumus XP pool: 100 + tier
                $xpPool = 100 + $tier;

                $battle = Battle::create([
                    'skill_id' => $skillId,
                    'player1_id' => $user->id,
                    'player2_id' => $opponent->id,
                    'tier' => $tier,
                    'difficulty' => 'medium',
                    'status' => 'active',
                    'player1_score' => 0,
                    'player2_score' => 0,
                    'xp_pool' => $xpPool,
                    'started_at' => now(),
                ]);

                // Pilih 3 soal untuk skill ini
                $questions = BattleQuestion::where('skill_id', $skillId)
                    ->where('status', 'approved')
                    ->inRandomOrder()
                    ->limit(3)
                    ->get();

                // Fallback jika soal spesifik skill belum cukup
                if ($questions->count() < 3) {
                    $extraQuestions = BattleQuestion::where('status', 'approved')
                        ->whereNotIn('id', $questions->pluck('id'))
                        ->inRandomOrder()
                        ->limit(3 - $questions->count())
                        ->get();
                    $questions = $questions->merge($extraQuestions);
                }

                foreach ($questions as $index => $q) {
                    BattleRound::create([
                        'battle_id' => $battle->id,
                        'round_no' => $index + 1,
                        'question_id' => $q->id,
                        'time_limit_seconds' => 6,
                        'started_at' => now(),
                    ]);
                }

                return $battle;
            });

            return response()->json([
                'status' => 'matched',
                'message' => 'Lawan ditemukan! Arena battle dimulai.',
                'data' => [
                    'battle_id' => $battle->id,
                    'battle' => $battle->load(['player1', 'player2', 'skill', 'rounds.question']),
                ],
            ]);
        }

        // Masuk antrean
        BattleQueue::updateOrCreate(
            ['user_id' => $user->id],
            [
                'skill_id' => $skillId,
                'tier' => $tier,
                'joined_at' => now(),
            ]
        );

        return response()->json([
            'status' => 'queued',
            'message' => 'Sedang mencari lawan yang seimbang (Tier '.$tier.')...',
            'data' => [
                'skill_id' => $skillId,
                'tier' => $tier,
            ],
        ]);
    }

    /**
     * Check matchmaking queue status or active battle.
     */
    public function queueStatus(Request $request): JsonResponse
    {
        $user = $request->user();

        // Cek apakah ada battle active
        $activeBattle = Battle::where(function ($q) use ($user) {
            $q->where('player1_id', $user->id)
                ->orWhere('player2_id', $user->id);
        })
            ->where('status', 'active')
            ->latest()
            ->with(['player1', 'player2', 'skill', 'rounds.question'])
            ->first();

        if ($activeBattle) {
            return response()->json([
                'status' => 'matched',
                'battle' => $activeBattle,
            ]);
        }

        $queued = BattleQueue::where('user_id', $user->id)->first();

        return response()->json([
            'status' => $queued ? 'queued' : 'idle',
            'queue' => $queued,
        ]);
    }

    /**
     * Cancel queue.
     */
    public function cancelQueue(Request $request): JsonResponse
    {
        BattleQueue::where('user_id', $request->user()->id)->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Antrean battle dibatalkan',
        ]);
    }

    /**
     * Get battle detail and rounds.
     */
    public function show(int $id): JsonResponse
    {
        $battle = Battle::with([
            'player1',
            'player2',
            'skill',
            'rounds.question',
            'answers',
        ])->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data' => $battle,
        ]);
    }

    /**
     * Submit answer for a round.
     */
    public function submitAnswer(Request $request, int $battleId): JsonResponse
    {
        $user = $request->user();
        $battle = Battle::findOrFail($battleId);

        if ($battle->player1_id !== $user->id && $battle->player2_id !== $user->id) {
            return response()->json(['status' => 'error', 'message' => 'Bukan peserta battle ini.'], 403);
        }

        $validated = $request->validate([
            'round_no' => 'required|integer|min:1|max:3',
            'chosen_option' => 'required|integer',
            'time_taken_ms' => 'required|integer|min:0|max:6000',
        ]);

        $round = BattleRound::where('battle_id', $battle->id)
            ->where('round_no', $validated['round_no'])
            ->with('question')
            ->firstOrFail();

        $question = $round->question;
        $isCorrect = ($validated['chosen_option'] === $question->correct_option);

        // Rumus points_earned:
        // salah / habis waktu = 0
        // benar = 100 + 100 * (sisa_waktu / batas_waktu) -> rentang 100..200
        $pointsEarned = 0;
        if ($isCorrect) {
            $timeRemainingRatio = (6000 - min(6000, $validated['time_taken_ms'])) / 6000.0;
            $pointsEarned = 100 + (int) round(100 * $timeRemainingRatio);
        }

        $answer = BattleAnswer::updateOrCreate(
            [
                'battle_id' => $battle->id,
                'question_id' => $question->id,
                'user_id' => $user->id,
            ],
            [
                'chosen_option' => $validated['chosen_option'],
                'is_correct' => $isCorrect ? 1 : 0,
                'points_earned' => $pointsEarned,
                'time_taken_ms' => $validated['time_taken_ms'],
                'answered_at' => now(),
            ]
        );

        // Update akumulasi skor battle
        if ($user->id === $battle->player1_id) {
            $p1Score = BattleAnswer::where('battle_id', $battle->id)->where('user_id', $battle->player1_id)->sum('points_earned');
            $battle->update(['player1_score' => $p1Score]);
        } else {
            $p2Score = BattleAnswer::where('battle_id', $battle->id)->where('user_id', $battle->player2_id)->sum('points_earned');
            $battle->update(['player2_score' => $p2Score]);
        }

        // Cek jika seluruh 3 ronde telah dijawab kedua pemain
        $totalAnswers = BattleAnswer::where('battle_id', $battle->id)->count();
        if ($totalAnswers >= 6) {
            $this->finalizeBattle($battle->fresh());
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'is_correct' => $isCorrect,
                'correct_option' => $question->correct_option,
                'points_earned' => $pointsEarned,
                'explanation' => $question->explanation,
                'battle' => $battle->fresh(['rounds.question', 'answers']),
            ],
        ]);
    }

    /**
     * Finalize battle outcome and distribute XP pool.
     */
    protected function finalizeBattle(Battle $battle): void
    {
        $p1 = $battle->player1;
        $p2 = $battle->player2;
        $pool = $battle->xp_pool;

        $p1Score = $battle->player1_score;
        $p2Score = $battle->player2_score;

        if ($p1Score > $p2Score) {
            $winnerId = $p1->id;
            $result = 'player1';
            $p1Xp = (int) round($pool * 0.7);
            $p2Xp = $pool - $p1Xp;
            $p1Reason = 'battle_win';
            $p2Reason = 'battle_lose';
        } elseif ($p2Score > $p1Score) {
            $winnerId = $p2->id;
            $result = 'player2';
            $p2Xp = (int) round($pool * 0.7);
            $p1Xp = $pool - $p2Xp;
            $p1Reason = 'battle_lose';
            $p2Reason = 'battle_win';
        } else {
            $winnerId = null;
            $result = 'draw';
            $p1Xp = (int) round($pool / 2);
            $p2Xp = $pool - $p1Xp;
            $p1Reason = 'battle_draw';
            $p2Reason = 'battle_draw';
        }

        $battle->update([
            'status' => 'finished',
            'winner_id' => $winnerId,
            'result' => $result,
            'player1_xp_gain' => $p1Xp,
            'player2_xp_gain' => $p2Xp,
            'finished_at' => now(),
        ]);

        $p1->addXp($p1Xp, $p1Reason, 'battle', $battle->id);
        $p2->addXp($p2Xp, $p2Reason, 'battle', $battle->id);
    }

    /**
     * Get user's recent battle history.
     */
    public function history(Request $request): JsonResponse
    {
        $user = $request->user();

        $battles = Battle::where(function ($q) use ($user) {
            $q->where('player1_id', $user->id)
                ->orWhere('player2_id', $user->id);
        })
            ->with(['player1', 'player2', 'skill', 'winner'])
            ->latest()
            ->limit(10)
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $battles,
        ]);
    }

    /**
     * Direct challenge parity with Web createChallenge.
     */
    public function challenge(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->canBattle()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Level XP belum mencukupi! Minimal XP Tier 50 untuk 1v1 Battle.',
            ], 403);
        }

        $validated = $request->validate([
            'skill_id' => 'required|exists:skills,id',
            'opponent_id' => 'required|exists:users,id|different:'.$user->id,
        ]);

        $skillId = $validated['skill_id'];
        $opponent = User::findOrFail($validated['opponent_id']);
        $tier = $user->xp_tier ?: 50;
        $xpPool = 100 + $tier;

        $battle = DB::transaction(function () use ($user, $opponent, $skillId, $tier, $xpPool) {
            $b = Battle::create([
                'skill_id' => $skillId,
                'player1_id' => $user->id,
                'player2_id' => $opponent->id,
                'tier' => $tier,
                'difficulty' => 'medium',
                'status' => 'active',
                'player1_score' => 0,
                'player2_score' => 0,
                'xp_pool' => $xpPool,
                'started_at' => now(),
            ]);

            // Assign 3 questions
            $questions = BattleQuestion::where('skill_id', $skillId)
                ->where('status', 'approved')
                ->inRandomOrder()
                ->limit(3)
                ->get();

            if ($questions->count() < 3) {
                $extra = BattleQuestion::where('status', 'approved')
                    ->whereNotIn('id', $questions->pluck('id'))
                    ->inRandomOrder()
                    ->limit(3 - $questions->count())
                    ->get();
                $questions = $questions->merge($extra);
            }

            foreach ($questions as $index => $q) {
                BattleRound::create([
                    'battle_id' => $b->id,
                    'round_no' => $index + 1,
                    'question_id' => $q->id,
                    'time_limit_seconds' => 6,
                    'started_at' => now(),
                ]);
            }

            return $b;
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Tantangan duel berhasil dikirim!',
            'data' => [
                'battle_id' => $battle->id,
                'battle' => $battle->load(['player1', 'player2', 'skill', 'rounds.question']),
            ],
        ], 201);
    }
}
