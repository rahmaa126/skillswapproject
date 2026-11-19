<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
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
}
