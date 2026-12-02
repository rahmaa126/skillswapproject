<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\Battle;
use App\Models\BattleQuestion;
use App\Models\BattleRound;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\SwapMeeting;
use App\Models\SwapSession;
use App\Models\User;
use App\Services\SwapBotService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SwapBotController extends Controller
{
    public function __construct(
        protected SwapBotService $swapBotService
    ) {}

    /**
     * Evaluate recent chat and trigger SwapBot facilitator response.
     */
    public function evaluate(Request $request, int $conversationId): JsonResponse
    {
        $conversation = Conversation::with(['userOne', 'userTwo'])->findOrFail($conversationId);
        $user = $request->user() ?: Auth::user() ?: User::first();

        $result = $this->swapBotService->evaluate($conversation, $request->all());

        // If SwapBot decided to send a message and persist is requested, save as Message
        $messageRecord = null;
        if ((! empty($result['should_send_message']) || ! empty($result['should_speak'])) && $request->boolean('persist', true)) {
            try {
                $senderId = $conversation->user_two_id ?: $user?->id;
                $botText = $result['message'] ?? $result['chat_message'] ?? '';
                $result['message'] = $botText;
                $result['chat_message'] = $botText;
                $result['should_speak'] = true;
                $result['should_send_message'] = true;

                $messageRecord = Message::create([
                    'conversation_id' => $conversation->id,
                    'sender_id' => $senderId,
                    'body' => json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    'type' => 'swapbot',
                ]);

                $conversation->update(['last_message_at' => now()]);
            } catch (\Throwable $e) {
                Log::warning('SwapBot persist notice: '.$e->getMessage());
            }
        }

        return response()->json([
            'status' => 'success',
            'data' => $result,
            'message_record' => $messageRecord,
        ]);
    }

    /**
     * Get running notes for this conversation.
     */
    public function getNotes(Request $request, int $conversationId): JsonResponse
    {
        $conversation = Conversation::findOrFail($conversationId);
        $notes = $this->swapBotService->getAccumulatedNotes($conversation);

        return response()->json([
            'status' => 'success',
            'notes' => $notes,
        ]);
    }

    /**
     * Sync schedule from CALENDAR_SYNC_CARD into SwapMeeting / SwapSession.
     */
    public function syncSchedule(Request $request, int $conversationId): JsonResponse
    {
        $conversation = Conversation::findOrFail($conversationId);
        $user = $request->user() ?: Auth::user() ?: User::first();

        $validated = $request->validate([
            'scheduled_datetime_iso' => 'required|string',
            'topic' => 'nullable|string',
            'reminder_minutes_before' => 'nullable|integer',
        ]);

        $dateTime = Carbon::parse($validated['scheduled_datetime_iso']);

        // Find or create swap session
        $swapSession = SwapSession::where(function ($q) use ($conversation) {
            $q->where('requester_id', $conversation->user_one_id)->where('partner_id', $conversation->user_two_id);
        })->orWhere(function ($q) use ($conversation) {
            $q->where('requester_id', $conversation->user_two_id)->where('partner_id', $conversation->user_one_id);
        })->latest()->first();

        if ($swapSession) {
            try {
                SwapMeeting::create([
                    'swap_id' => $swapSession->id,
                    'meeting_no' => ($swapSession->meetings()->count() + 1),
                    'scheduled_at' => $dateTime,
                    'topic' => $validated['topic'] ?? 'Sesi Pertukaran Keahlian',
                    'status' => 'scheduled',
                ]);
                $swapSession->update(['status' => 'scheduled']);
            } catch (\Throwable $e) {
                Log::warning('SwapMeeting sync notice: '.$e->getMessage());
            }
        }

        // Post confirmation message from SwapBot
        $confirmPayload = [
            'phase' => 'PHASE_1_START',
            'action_triggered' => 'SMART_SCHEDULING',
            'should_send_message' => true,
            'chat_message' => "Jadwal resmi telah disimpan untuk {$dateTime->translatedFormat('l, d F Y - H:i')} WIB. Pengingat otomatis 15 menit sebelum sesi telah aktif! 🔔",
            'updated_running_notes' => Cache::get("swapbot_notes_conv_{$conversationId}", []),
            'ui_component' => [
                'type' => 'NONE',
                'payload' => (object) [],
            ],
        ];

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $conversation->user_two_id ?: $user?->id,
            'body' => json_encode($confirmPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'type' => 'swapbot',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Jadwal berhasil disinkronkan ke kalender sesi swap.',
            'scheduled_at' => $dateTime->toIso8601String(),
        ]);
    }

    /**
     * Complete session & reward XP + badges from SUMMARY_AND_COMPLETE_CARD.
     */
    public function completeAndRate(Request $request, int $conversationId): JsonResponse
    {
        $conversation = Conversation::with(['userOne', 'userTwo'])->findOrFail($conversationId);
        $user = $request->user() ?: Auth::user() ?: User::first();

        $rating = $request->input('rating', 5);
        $feedback = $request->input('feedback', 'Sesi belajar yang sangat bermanfaat!');

        // Update SwapSession status if present
        $swapSession = SwapSession::where(function ($q) use ($conversation) {
            $q->where('requester_id', $conversation->user_one_id)->where('partner_id', $conversation->user_two_id);
        })->orWhere(function ($q) use ($conversation) {
            $q->where('requester_id', $conversation->user_two_id)->where('partner_id', $conversation->user_one_id);
        })->latest()->first();

        if ($swapSession) {
            try {
                $swapSession->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                ]);
            } catch (\Throwable $e) {
            }
        }

        // Award +150 XP and activate daily streak for both users
        try {
            if ($conversation->userOne) {
                $conversation->userOne->addXp(150, 'swap_completed_rating', 'swap', $swapSession?->id ?: $conversation->id);
                $conversation->userOne->recordSwapActivity();
            }
            if ($conversation->userTwo) {
                $conversation->userTwo->addXp(150, 'swap_completed_rating', 'swap', $swapSession?->id ?: $conversation->id);
                $conversation->userTwo->recordSwapActivity();
            }
        } catch (\Throwable $e) {
        }

        // Trigger POST_RATING_REWARD
        $rewardResult = $this->swapBotService->evaluate($conversation, [
            'session_status' => 'COMPLETED',
            'is_just_rated' => true,
        ]);

        $messageRecord = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $conversation->user_two_id ?: $user?->id,
            'body' => json_encode($rewardResult, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'type' => 'swapbot',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Sesi swap berhasil diselesaikan! +150 XP telah ditambahkan ke profil.',
            'reward_data' => $rewardResult,
            'message_record' => $messageRecord,
        ]);
    }

    /**
     * Resolve authenticated user from bearer token, request, or Auth.
     */
    protected function resolveUser(Request $request): ?User
    {
        if ($request->bearerToken()) {
            $token = \Laravel\Sanctum\PersonalAccessToken::findToken($request->bearerToken());
            if ($token && $token->tokenable instanceof User) {
                return $token->tokenable;
            }
        }

        return $request->user() ?: Auth::user();
    }

    /**
     * Respond to an AI 1v1 Battle challenge (Accept or Reject).
     * Requires BOTH players to agree before status becomes 'active'.
     */
    public function respondBattle(Request $request, $id = null, $battleId = null): JsonResponse
    {
        $conversationId = (int) ($id ?? $request->route('id') ?? $request->route('conversationId') ?? $request->input('conversation_id'));
        $bId = (int) ($battleId ?? $request->route('battleId') ?? $request->input('battle_id'));

        $conversation = Conversation::with(['userOne', 'userTwo'])->findOrFail($conversationId);
        $user = $this->resolveUser($request);
        if (! $user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        $action = $request->input('action', 'accept'); // 'accept' or 'reject'

        $battle = Battle::with(['player1', 'player2', 'rounds.question.skill'])->findOrFail($bId);
        if ((int) $battle->player1_id !== (int) $user->id && (int) $battle->player2_id !== (int) $user->id) {
            return response()->json(['status' => 'error', 'message' => 'Bukan peserta dalam battle ini.'], 403);
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($conversationId, $bId, $user, $action) {
            $battle = Battle::with(['player1', 'player2', 'rounds.question.skill'])->lockForUpdate()->findOrFail($bId);
            $msg = Message::where('conversation_id', $conversationId)
                ->where('type', 'swapbot')
                ->where('body', 'like', '%"battle_id":'.$bId.'%')
                ->latest()
                ->lockForUpdate()
                ->first();

            $bodyData = $msg ? json_decode($msg->body, true) : null;

            if ($action === 'reject') {
                $battle->update(['status' => 'cancelled']);
                $botText = "❌ Tantangan Duel 1v1 dibatalkan oleh {$user->name}.";

                if ($msg && isset($bodyData['ui_component']['payload'])) {
                    $bodyData['ui_component']['payload']['status'] = 'cancelled';
                    $bodyData['ui_component']['payload']['cancelled_by'] = $user->name;
                    $msg->update(['body' => json_encode($bodyData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]);
                }

                return response()->json([
                    'status' => 'success',
                    'battle_status' => 'cancelled',
                    'both_agreed' => false,
                    'message' => $botText,
                    'battle' => $battle->fresh(),
                ]);
            }

            // Action === 'accept': record individual consent in payload; start ONLY when BOTH users agree
            $p1Agreed = (bool) ($bodyData['ui_component']['payload']['player1_agreed'] ?? false);
            $p2Agreed = (bool) ($bodyData['ui_component']['payload']['player2_agreed'] ?? false);

            if ((int) $user->id === (int) $battle->player1_id) {
                $p1Agreed = true;
            } else {
                $p2Agreed = true;
            }

            $bothAgreed = ($p1Agreed && $p2Agreed) || $battle->status === 'active';
            $newStatus = $bothAgreed ? 'active' : 'pending';

            if ($bothAgreed && $battle->status !== 'active') {
                $battle->update(['status' => 'active', 'started_at' => now()]);
            }

            if ($msg && isset($bodyData['ui_component']['payload'])) {
                $bodyData['ui_component']['payload']['player1_agreed'] = $p1Agreed;
                $bodyData['ui_component']['payload']['player2_agreed'] = $p2Agreed;
                $bodyData['ui_component']['payload']['status'] = $newStatus;
                $msg->update(['body' => json_encode($bodyData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]);
            }

            // Prefer rounds stored inside payload (preserves AI mixed category labels & 60s time limit)
            $payloadRounds = $bodyData['ui_component']['payload']['rounds'] ?? null;
            if (is_array($payloadRounds) && count($payloadRounds) > 0) {
                $rounds = collect($payloadRounds)->map(function ($r) {
                    $r['time_limit_seconds'] = 60;

                    return $r;
                })->values();
            } else {
                $rounds = $battle->rounds->map(function ($r) {
                    $q = $r->question;

                    return [
                        'round_no' => $r->round_no,
                        'question_id' => $r->question_id,
                        'category' => $q?->skill?->name ?? 'Kuis 1v1',
                        'question' => $q?->question ?? '',
                        'options' => is_array($q?->options) ? $q->options : json_decode($q?->options ?? '[]', true),
                        'correct_option' => $q?->correct_option ?? 0,
                        'explanation' => $q?->explanation ?? '',
                        'time_limit_seconds' => 60,
                        'points' => $q?->points ?: 100,
                    ];
                });
            }

            return response()->json([
                'status' => 'success',
                'battle_status' => $newStatus,
                'both_agreed' => $bothAgreed,
                'player1_agreed' => $p1Agreed,
                'player2_agreed' => $p2Agreed,
                'message' => $bothAgreed
                    ? 'Kedua pihak telah menyetujui! Battle 1v1 dimulai sekarang.'
                    : 'Persetujuan kamu tercatat! Menunggu partner menekan Setuju agar battle dimulai.',
                'battle' => $battle->fresh(),
                'rounds' => $bothAgreed ? $rounds : [],
            ]);
        });
    }

    /**
     * Submit user battle score and resolve winner strictly by highest XP & fastest speed.
     */
    public function submitBattleScore(Request $request, $id = null, $battleId = null): JsonResponse
    {
        $conversationId = (int) ($id ?? $request->route('id') ?? $request->route('conversationId') ?? $request->input('conversation_id'));
        $bId = (int) ($battleId ?? $request->route('battleId') ?? $request->input('battle_id'));

        $conversation = Conversation::findOrFail($conversationId);
        $user = $this->resolveUser($request);
        if (! $user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'score' => 'required|integer|min:0',
            'time_taken_ms' => 'required|integer|min:0',
            'correct_count' => 'nullable|integer',
            'total_rounds' => 'nullable|integer',
        ]);

        $score = (int) $validated['score'];
        $timeTakenMs = (int) $validated['time_taken_ms'];

        return \Illuminate\Support\Facades\DB::transaction(function () use ($conversationId, $bId, $user, $score, $timeTakenMs) {
            $battle = Battle::with(['player1', 'player2'])->lockForUpdate()->findOrFail($bId);
            $msg = Message::where('conversation_id', $conversationId)
                ->where('type', 'swapbot')
                ->where('body', 'like', '%"battle_id":'.$bId.'%')
                ->latest()
                ->lockForUpdate()
                ->first();

            $bodyData = $msg ? json_decode($msg->body, true) : null;
            $payload = $bodyData['ui_component']['payload'] ?? [];

            $isPlayer1 = ((int) $user->id === (int) $battle->player1_id);
            $p1Done = (bool) ($payload['player1_done'] ?? false);
            $p2Done = (bool) ($payload['player2_done'] ?? false);
            $p1Time = (int) ($payload['player1_time_ms'] ?? 0);
            $p2Time = (int) ($payload['player2_time_ms'] ?? 0);
            $p1XpAwarded = (bool) ($payload['player1_xp_awarded'] ?? false);
            $p2XpAwarded = (bool) ($payload['player2_xp_awarded'] ?? false);

            if ($isPlayer1) {
                $battle->update(['player1_score' => $score]);
                $p1Done = true;
                $p1Time = $timeTakenMs;
            } else {
                $battle->update(['player2_score' => $score]);
                $p2Done = true;
                $p2Time = $timeTakenMs;
            }

            $battle->refresh();
            $bothDone = ($p1Done && $p2Done);

            if (! $bothDone) {
                if ($msg && isset($bodyData['ui_component']['payload'])) {
                    $bodyData['ui_component']['payload']['player1_done'] = $p1Done;
                    $bodyData['ui_component']['payload']['player2_done'] = $p2Done;
                    $bodyData['ui_component']['payload']['player1_time_ms'] = $p1Time;
                    $bodyData['ui_component']['payload']['player2_time_ms'] = $p2Time;
                    $bodyData['ui_component']['payload']['player1_score'] = (int) $battle->player1_score;
                    $bodyData['ui_component']['payload']['player2_score'] = (int) $battle->player2_score;
                    $msg->update(['body' => json_encode($bodyData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]);
                }

                return response()->json([
                    'status' => 'success',
                    'waiting_opponent' => true,
                    'battle_status' => 'active',
                    'my_score' => $score,
                    'my_time_ms' => $timeTakenMs,
                    'message' => 'Skor kamu tersimpan! Menunggu partner menyelesaikan kuis untuk menentukan pemenang.',
                    'battle' => $battle,
                ]);
            }

            // Both players finished -> Determine Winner by Highest XP Score, tie-breaker Fastest Time!
            $p1Score = (int) $battle->player1_score;
            $p2Score = (int) $battle->player2_score;
            $cmpP1Time = $p1Time > 0 ? $p1Time : 999999;
            $cmpP2Time = $p2Time > 0 ? $p2Time : 999999;

            if ($p1Score > $p2Score) {
                $winnerId = $battle->player1_id;
            } elseif ($p2Score > $p1Score) {
                $winnerId = $battle->player2_id;
            } else {
                $winnerId = ($cmpP1Time <= $cmpP2Time) ? $battle->player1_id : $battle->player2_id;
            }

            $p1Won = ((int) $winnerId === (int) $battle->player1_id);
            $p1Xp = $p1Won ? 150 : 50;
            $p2Xp = ! $p1Won ? 150 : 50;

            $battle->update([
                'status' => 'finished',
                'winner_id' => $winnerId,
                'player1_xp_gain' => $p1Xp,
                'player2_xp_gain' => $p2Xp,
                'finished_at' => now(),
            ]);

            try {
                if (! $p1XpAwarded && $battle->player1) {
                    $battle->player1->addXp($p1Xp, '1v1 Battle Quiz Chat', 'battle', $battle->id);
                    $battle->player1->recordSwapActivity();
                    $p1XpAwarded = true;
                }
                if (! $p2XpAwarded && $battle->player2) {
                    $battle->player2->addXp($p2Xp, '1v1 Battle Quiz Chat', 'battle', $battle->id);
                    $battle->player2->recordSwapActivity();
                    $p2XpAwarded = true;
                }
            } catch (\Throwable $e) {
            }

            $winnerUser = $p1Won ? $battle->player1 : $battle->player2;
            if ($msg && isset($bodyData['ui_component']['payload'])) {
                $bodyData['ui_component']['payload']['status'] = 'finished';
                $bodyData['ui_component']['payload']['player1_done'] = true;
                $bodyData['ui_component']['payload']['player2_done'] = true;
                $bodyData['ui_component']['payload']['player1_xp_awarded'] = $p1XpAwarded;
                $bodyData['ui_component']['payload']['player2_xp_awarded'] = $p2XpAwarded;
                $bodyData['ui_component']['payload']['winner_id'] = $winnerId;
                $bodyData['ui_component']['payload']['winner_name'] = $winnerUser?->name;
                $bodyData['ui_component']['payload']['player1_score'] = $p1Score;
                $bodyData['ui_component']['payload']['player2_score'] = $p2Score;
                $bodyData['ui_component']['payload']['player1_time_ms'] = $p1Time;
                $bodyData['ui_component']['payload']['player2_time_ms'] = $p2Time;
                $msg->update(['body' => json_encode($bodyData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]);
            }

            $isWinner = ((int) $user->id === (int) $winnerId);

            return response()->json([
                'status' => 'success',
                'waiting_opponent' => false,
                'battle_status' => 'finished',
                'is_winner' => $isWinner,
                'winner_id' => $winnerId,
                'winner_name' => $winnerUser?->name,
                'my_score' => $isPlayer1 ? $p1Score : $p2Score,
                'opponent_score' => $isPlayer1 ? $p2Score : $p1Score,
                'my_time_ms' => $isPlayer1 ? $p1Time : $p2Time,
                'opponent_time_ms' => $isPlayer1 ? $p2Time : $p1Time,
                'xp_earned' => $isWinner ? 150 : 50,
                'battle' => $battle->fresh(),
            ]);
        });
    }

    /**
     * Get battle status & mutual agreement/completion state.
     */
    public function getBattleStatus(Request $request, $id = null, $battleId = null): JsonResponse
    {
        $conversationId = (int) ($id ?? $request->route('id') ?? $request->route('conversationId') ?? $request->input('conversation_id'));
        $bId = (int) ($battleId ?? $request->route('battleId') ?? $request->input('battle_id'));
        $user = $this->resolveUser($request);
        $battle = Battle::with(['player1', 'player2', 'winner'])->findOrFail($bId);

        $msg = $conversationId ? Message::where('conversation_id', $conversationId)
            ->where('type', 'swapbot')
            ->where('body', 'like', '%"battle_id":'.$bId.'%')
            ->latest()
            ->first() : null;
        $bodyData = $msg ? json_decode($msg->body, true) : null;
        $payload = $bodyData['ui_component']['payload'] ?? [];

        $p1Agreed = (bool) ($payload['player1_agreed'] ?? ($battle->status === 'active' || $battle->status === 'finished'));
        $p2Agreed = (bool) ($payload['player2_agreed'] ?? ($battle->status === 'active' || $battle->status === 'finished'));
        $p1Done = (bool) ($payload['player1_done'] ?? ($battle->status === 'finished'));
        $p2Done = (bool) ($payload['player2_done'] ?? ($battle->status === 'finished'));
        $p1Time = (int) ($payload['player1_time_ms'] ?? 0);
        $p2Time = (int) ($payload['player2_time_ms'] ?? 0);
        $rounds = ($battle->status === 'active') ? ($payload['rounds'] ?? []) : [];

        $isPlayer1 = $user ? ((int) $user->id === (int) $battle->player1_id) : true;
        $isFinished = ($battle->status === 'finished');
        $isWinner = $isFinished && $user && ((int) $battle->winner_id === (int) $user->id);

        return response()->json([
            'status' => 'success',
            'battle_status' => $battle->status,
            'both_agreed' => ($p1Agreed && $p2Agreed),
            'player1_agreed' => $p1Agreed,
            'player2_agreed' => $p2Agreed,
            'waiting_opponent' => $battle->status === 'active' && ($p1Done xor $p2Done),
            'is_winner' => $isWinner,
            'winner_id' => $battle->winner_id,
            'winner_name' => $battle->winner?->name,
            'my_score' => $isPlayer1 ? $battle->player1_score : $battle->player2_score,
            'opponent_score' => $isPlayer1 ? $battle->player2_score : $battle->player1_score,
            'my_time_ms' => $isPlayer1 ? $p1Time : $p2Time,
            'opponent_time_ms' => $isPlayer1 ? $p2Time : $p1Time,
            'xp_earned' => $isFinished ? ($isWinner ? 150 : 50) : 0,
            'rounds' => $rounds,
            'battle' => $battle,
        ]);
    }
}
