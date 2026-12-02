<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\Battle;
use App\Models\BattleChallenge;
use App\Models\BattleQueue;
use App\Services\BattleArenaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BattleController extends Controller
{
    public function __construct(
        protected BattleArenaService $battleArenaService
    ) {}

    /**
     * Get the authenticated user's profile skills (Single Source of Truth with Profile).
     */
    public function mySkills(Request $request): JsonResponse
    {
        $skills = $this->battleArenaService->getUserArenaSkills($request->user());

        return response()->json([
            'status' => 'success',
            'data' => $skills,
        ]);
    }

    /**
     * Get eligible community opponents who share the selected skill_id and meet >= 50 XP.
     */
    public function opponents(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'skill_id' => 'required|integer|exists:skills,id',
            'strict_level' => 'nullable|boolean',
        ]);

        $opponents = $this->battleArenaService->getEligibleOpponents(
            user: $request->user(),
            skillId: (int) $validated['skill_id'],
            strictLevel: (bool) ($validated['strict_level'] ?? false)
        );

        return response()->json([
            'status' => 'success',
            'data' => $opponents,
        ]);
    }

    /**
     * List incoming and outgoing direct challenges for real-time Web Bell / Mobile sync.
     */
    public function challenges(Request $request): JsonResponse
    {
        $user = $request->user();

        BattleChallenge::where('status', 'pending')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);

        $incoming = BattleChallenge::with(['challenger', 'skill.category'])
            ->where('opponent_id', $user->id)
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->get();

        $outgoing = BattleChallenge::with(['opponent', 'skill.category', 'battle'])
            ->where('challenger_id', $user->id)
            ->whereIn('status', ['pending', 'accepted'])
            ->latest('id')
            ->limit(10)
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'incoming' => $incoming,
                'outgoing' => $outgoing,
            ],
        ]);
    }

    /**
     * Join 1v1 Smart Matchmaking queue (with optional AI Bot fallback).
     */
    public function joinQueue(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'skill_id' => 'required|integer|exists:skills,id',
            'platform' => 'nullable|in:web,mobile',
            'allow_bot_fallback' => 'nullable|boolean',
        ]);

        $res = $this->battleArenaService->joinMatchmaking(
            user: $request->user(),
            skillId: (int) $validated['skill_id'],
            platform: (string) ($validated['platform'] ?? 'mobile'),
            allowBotFallback: (bool) ($validated['allow_bot_fallback'] ?? false)
        );

        return response()->json([
            'status' => $res['status'],
            'message' => $res['message'],
            'is_bot_match' => $res['is_bot_match'] ?? false,
            'data' => [
                'battle_id' => $res['battle']['id'] ?? null,
                'battle' => $res['battle'] ?? null,
                'queue' => $res['queue'] ?? null,
            ],
        ]);
    }

    /**
     * Check matchmaking queue status, matched battle, or pending accepted challenge.
     */
    public function queueStatus(Request $request): JsonResponse
    {
        $user = $request->user();

        $activeBattle = Battle::where(function ($q) use ($user): void {
            $q->where('player1_id', $user->id)
                ->orWhere('player2_id', $user->id);
        })
            ->whereIn('status', ['ongoing', 'active'])
            ->latest('id')
            ->first();

        if ($activeBattle) {
            return response()->json([
                'status' => 'matched',
                'battle' => $this->battleArenaService->formatBattlePayload($activeBattle, $user),
            ]);
        }

        $queued = BattleQueue::where('user_id', $user->id)
            ->where('status', 'waiting')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        return response()->json([
            'status' => $queued ? 'queued' : 'idle',
            'queue' => $queued,
        ]);
    }

    /**
     * Cancel matchmaking queue.
     */
    public function cancelQueue(Request $request): JsonResponse
    {
        BattleQueue::where('user_id', $request->user()->id)
            ->where('status', 'waiting')
            ->update(['status' => 'cancelled']);

        return response()->json([
            'status' => 'success',
            'message' => 'Antrean battle dibatalkan.',
        ]);
    }

    /**
     * Send a direct duel challenge to an eligible opponent.
     */
    public function challenge(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'skill_id' => 'required|integer|exists:skills,id',
            'opponent_id' => 'required|integer|exists:users,id|different:'.$user->id,
            'platform' => 'nullable|in:web,mobile',
        ]);

        $challenge = $this->battleArenaService->sendDirectChallenge(
            challenger: $user,
            opponentId: (int) $validated['opponent_id'],
            skillId: (int) $validated['skill_id'],
            platform: (string) ($validated['platform'] ?? 'mobile')
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Tantangan duel berhasil dikirim ke '.$challenge->opponent->name.'! Berlaku 5 menit.',
            'data' => [
                'challenge_id' => $challenge->id,
                'challenge' => $challenge,
            ],
        ], 201);
    }

    /**
     * Respond to a direct duel challenge (accept or decline).
     */
    public function respondChallenge(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'action' => 'required|in:accept,decline',
        ]);

        $res = $this->battleArenaService->respondDirectChallenge(
            user: $request->user(),
            challengeId: $id,
            action: $validated['action']
        );

        return response()->json([
            'status' => 'success',
            'challenge_status' => $res['status'],
            'message' => $res['message'],
            'data' => $res,
        ]);
    }

    /**
     * Get battle detail and server-synced timer state (reconnect safe).
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $battle = Battle::findOrFail($id);
        $user = $request->user();

        if ((int) $battle->player1_id !== (int) $user->id && (int) $battle->player2_id !== (int) $user->id) {
            return response()->json(['status' => 'error', 'message' => 'Bukan peserta battle ini.'], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => $this->battleArenaService->formatBattlePayload($battle, $user),
        ]);
    }

    /**
     * Sync live round & server remaining_ms on Mobile/Web reconnect.
     */
    public function sync(Request $request, int $id): JsonResponse
    {
        return $this->show($request, $id);
    }

    /**
     * Submit round answer with 60s / 60000ms precision and accuracy->speed evaluation.
     */
    public function submitAnswer(Request $request, int $battleId): JsonResponse
    {
        $validated = $request->validate([
            'round_no' => 'required|integer|min:1|max:10',
            'chosen_option' => 'nullable|integer|min:0|max:3',
            'time_taken_ms' => 'nullable|integer|min:0|max:60000',
            'response_time_ms' => 'nullable|integer|min:0|max:60000',
            'is_timeout' => 'nullable|boolean',
        ]);

        $clientTimeMs = (int) ($validated['response_time_ms'] ?? $validated['time_taken_ms'] ?? 0);
        $isTimeout = (bool) ($validated['is_timeout'] ?? ($validated['chosen_option'] === null));

        $res = $this->battleArenaService->submitAnswer(
            user: $request->user(),
            battleId: $battleId,
            roundNo: (int) $validated['round_no'],
            chosenOption: isset($validated['chosen_option']) ? (int) $validated['chosen_option'] : null,
            clientTimeMs: $clientTimeMs,
            isTimeout: $isTimeout
        );

        return response()->json([
            'status' => 'success',
            'data' => $res,
        ]);
    }

    /**
     * Get user's recent battle history.
     */
    public function history(Request $request): JsonResponse
    {
        $user = $request->user();

        $battles = Battle::where(function ($q) use ($user): void {
            $q->where('player1_id', $user->id)
                ->orWhere('player2_id', $user->id);
        })
            ->with(['player1', 'player2', 'skill', 'winner'])
            ->latest('id')
            ->limit(15)
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $battles,
        ]);
    }
}
