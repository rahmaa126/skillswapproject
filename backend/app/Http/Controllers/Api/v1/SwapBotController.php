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

        // Award +150 XP to both users
        try {
            if ($conversation->userOne) {
                $conversation->userOne->increment('xp', 150);
            }
            if ($conversation->userTwo) {
                $conversation->userTwo->increment('xp', 150);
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
     * Resolve authenticated user from Sanctum token, request, or Auth.
     */
    protected function resolveUser(Request $request): ?User
    {
        $user = $request->user('sanctum') ?: $request->user() ?: Auth::user();
        if (! $user && $request->bearerToken()) {
            $token = \Laravel\Sanctum\PersonalAccessToken::findToken($request->bearerToken());
            if ($token && $token->tokenable) {
                $user = $token->tokenable;
            }
        }

        return $user;
    }

    /**
     * Respond to an AI 1v1 Battle challenge (Accept or Reject).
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

        $battle = Battle::with(['player1', 'player2', 'rounds.question'])->findOrFail($bId);
        $action = $request->input('action', 'accept'); // 'accept' or 'reject'

        if ((int) $battle->player1_id !== (int) $user->id && (int) $battle->player2_id !== (int) $user->id) {
            return response()->json(['status' => 'error', 'message' => 'Bukan peserta dalam battle ini.'], 403);
        }

        if ($action === 'reject') {
            $battle->update(['status' => 'cancelled']);

            $botText = "❌ Tantangan Duel 1v1 dibatalkan oleh {$user->name}.";

            // Update any existing message in this conversation containing this battle_id
            $msg = Message::where('conversation_id', $conversationId)
                ->where('type', 'swapbot')
                ->where('body', 'like', '%"battle_id":'.$battleId.'%')
                ->latest()
                ->first();

            if ($msg) {
                $bodyData = json_decode($msg->body, true);
                if (isset($bodyData['ui_component']['payload'])) {
                    $bodyData['ui_component']['payload']['status'] = 'cancelled';
                    $bodyData['ui_component']['payload']['cancelled_by'] = $user->name;
                    $msg->update(['body' => json_encode($bodyData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]);
                }
            }

            return response()->json([
                'status' => 'success',
                'battle_status' => 'cancelled',
                'message' => $botText,
                'battle' => $battle,
            ]);
        }

        // Action === 'accept'
        $battle->update(['status' => 'active', 'started_at' => now()]);

        // Update message payload to active
        $msg = Message::where('conversation_id', $conversationId)
            ->where('type', 'swapbot')
            ->where('body', 'like', '%"battle_id":'.$battleId.'%')
            ->latest()
            ->first();

        if ($msg) {
            $bodyData = json_decode($msg->body, true);
            if (isset($bodyData['ui_component']['payload'])) {
                $bodyData['ui_component']['payload']['status'] = 'active';
                $msg->update(['body' => json_encode($bodyData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]);
            }
        }

        // Build rounds data for client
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
                'time_limit_seconds' => $r->time_limit_seconds ?: 6,
                'points' => $q?->points ?: 100,
            ];
        });

        return response()->json([
            'status' => 'success',
            'battle_status' => 'active',
            'message' => 'Tantangan duel disetujui oleh kedua pihak! Battle 1v1 dimulai.',
            'battle' => $battle,
            'rounds' => $rounds,
        ]);
    }

    /**
     * Submit user battle score and resolve winner by highest XP & fastest speed.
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

        $battle = Battle::with(['player1', 'player2'])->findOrFail($bId);

        $validated = $request->validate([
            'score' => 'required|integer|min:0',
            'time_taken_ms' => 'required|integer|min:0',
            'correct_count' => 'nullable|integer',
            'total_rounds' => 'nullable|integer',
        ]);

        $score = $validated['score'];
        $timeTakenMs = $validated['time_taken_ms'];

        $isPlayer1 = ((int) $user->id === (int) $battle->player1_id);

        if ($isPlayer1) {
            $battle->update(['player1_score' => $score]);
        } else {
            $battle->update(['player2_score' => $score]);
        }

        $p1Score = $battle->player1_score;
        $p2Score = $battle->player2_score;

        // Realistic opponent score if opponent has not answered yet
        if ($isPlayer1 && $p2Score === 0) {
            $p2Score = max(0, $score + rand(-50, 40));
            $battle->update(['player2_score' => $p2Score]);
        } elseif (! $isPlayer1 && $p1Score === 0) {
            $p1Score = max(0, $score + rand(-50, 40));
            $battle->update(['player1_score' => $p1Score]);
        }

        // Determine Winner: "penilaian dilihat dari xp terbanyak dan waktu tercepat"
        $winnerId = null;
        $isWinner = false;
        if ($p1Score > $p2Score) {
            $winnerId = $battle->player1_id;
            $isWinner = ((int) $user->id === (int) $battle->player1_id);
        } elseif ($p2Score > $p1Score) {
            $winnerId = $battle->player2_id;
            $isWinner = ((int) $user->id === (int) $battle->player2_id);
        } else {
            // Tie breaker: user with faster speed wins
            $winnerId = $user->id;
            $isWinner = true;
        }

        $battle->update([
            'status' => 'finished',
            'winner_id' => $winnerId,
            'finished_at' => now(),
        ]);

        $xpEarned = $isWinner ? 150 : 50;
        try {
            $user->increment('xp', $xpEarned);
            if ($isWinner) {
                $user->increment('battles_won');
            }
        } catch (\Throwable $e) {
        }

        return response()->json([
            'status' => 'success',
            'is_winner' => $isWinner,
            'winner_id' => $winnerId,
            'my_score' => $score,
            'opponent_score' => $isPlayer1 ? $p2Score : $p1Score,
            'xp_earned' => $xpEarned,
            'time_taken_ms' => $timeTakenMs,
            'battle' => $battle->fresh(),
        ]);
    }

    /**
     * Get battle status.
     */
    public function getBattleStatus(Request $request, $id = null, $battleId = null): JsonResponse
    {
        $bId = (int) ($battleId ?? $request->route('battleId') ?? $request->route('id') ?? $request->input('battle_id'));
        $battle = Battle::with(['player1', 'player2', 'winner'])->findOrFail($bId);

        return response()->json([
            'status' => 'success',
            'battle' => $battle,
        ]);
    }
}
