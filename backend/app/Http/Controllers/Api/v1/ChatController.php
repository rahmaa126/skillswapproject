<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Services\SwapBotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ChatController extends Controller
{
    public function conversations(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        // Keep current user marked as active
        $request->user()->update(['last_seen_at' => now(), 'is_online' => true]);

        $conversations = Conversation::where('user_one_id', $userId)
            ->orWhere('user_two_id', $userId)
            ->with([
                'userOne',
                'userTwo',
                'latestMessage',
            ])
            ->withCount([
                'messages as unread_count' => fn ($q) => $q->where('sender_id', '!=', $userId)->whereNull('read_at'),
            ])
            ->orderBy('last_message_at', 'desc')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $conversations,
        ]);
    }

    public function messages(Request $request, int $conversationId): JsonResponse
    {
        $userId = $request->user()->id;

        // Update current user activity
        $request->user()->update(['last_seen_at' => now(), 'is_online' => true]);

        $conversation = Conversation::where('id', $conversationId)
            ->where(fn ($q) => $q->where('user_one_id', $userId)->orWhere('user_two_id', $userId))
            ->with(['userOne', 'userTwo'])
            ->firstOrFail();

        $partner = $conversation->user_one_id === $userId ? $conversation->userTwo : $conversation->userOne;

        $messages = Message::where('conversation_id', $conversation->id)
            ->with('sender')
            ->orderBy('created_at', 'asc')
            ->get();

        // Mark as read
        Message::where('conversation_id', $conversation->id)
            ->where('sender_id', '!=', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'status' => 'success',
            'data' => $messages,
            'partner' => [
                'id' => $partner->id,
                'name' => $partner->name,
                'avatar' => $partner->avatar,
                'is_online' => $partner->is_online_status,
                'last_seen_at' => $partner->last_seen_at?->toIso8601String(),
                'last_seen_formatted' => $partner->last_seen_formatted,
            ],
        ]);
    }

    /**
     * Real-time Presence Heartbeat endpoint for active users.
     */
    public function heartbeat(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user) {
            $user->update([
                'last_seen_at' => now(),
                'is_online' => true,
            ]);
        }

        $partnerInfo = null;
        if ($request->filled('partner_id')) {
            $partner = User::find($request->input('partner_id'));
            if ($partner) {
                $partnerInfo = [
                    'id' => $partner->id,
                    'is_online' => $partner->is_online_status,
                    'last_seen_at' => $partner->last_seen_at?->toIso8601String(),
                    'last_seen_formatted' => $partner->last_seen_formatted,
                ];
            }
        }

        return response()->json([
            'status' => 'success',
            'is_online' => true,
            'partner' => $partnerInfo,
        ]);
    }

    /**
     * Mark user as offline when leaving or closing app.
     */
    public function offline(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user) {
            $user->update([
                'last_seen_at' => now(),
                'is_online' => false,
            ]);
        }

        return response()->json([
            'status' => 'success',
            'is_online' => false,
        ]);
    }

    public function sendMessage(Request $request, int $conversationId): JsonResponse
    {
        $userId = $request->user()->id;

        $conversation = Conversation::where('id', $conversationId)
            ->where(fn ($q) => $q->where('user_one_id', $userId)->orWhere('user_two_id', $userId))
            ->firstOrFail();

        $validated = $request->validate([
            'body' => 'nullable|string',
            'type' => 'nullable|string|in:text,image,link,audio,voice,document,file,video_call,swapbot',
            'file' => 'nullable|file|max:102400',
            'audio' => 'nullable|file|max:20480',
            'duration' => 'nullable|integer',
            'duration_seconds' => 'nullable|integer',
            'call_status' => 'nullable|string',
        ], [
            'file.max' => 'Ukuran foto atau berkas maksimal 100 MB.',
            'audio.max' => 'Ukuran voice note maksimal 20 MB.',
        ]);

        $type = $validated['type'] ?? 'text';
        $body = $validated['body'] ?? '';

        $uploadDir = public_path('uploads/chat');
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // 1. Handle File / Photo Attachment
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $originalName = $file->getClientOriginalName() ?: 'lampiran';
            $mime = $file->getMimeType() ?: 'application/octet-stream';
            $size = (int) $file->getSize();
            $extension = strtolower((string) ($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin'));

            $filename = 'att_'.time().'_'.uniqid().'.'.$extension;
            $file->move($uploadDir, $filename);

            $isImage = str_starts_with($mime, 'image/') || in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'heic'], true);
            $type = $isImage ? 'image' : 'document';

            $body = json_encode([
                'url' => '/uploads/chat/'.$filename,
                'name' => $originalName,
                'size' => $size,
                'extension' => $extension,
                'mime' => $mime,
                'caption' => $validated['body'] ?? '',
            ], JSON_UNESCAPED_SLASHES);
        }
        // 2. Handle Voice Note Audio Recording
        elseif ($request->hasFile('audio') || $type === 'audio' || $type === 'voice') {
            $type = 'audio';
            if ($request->hasFile('audio')) {
                $audio = $request->file('audio');
                $mime = $audio->getMimeType() ?: 'audio/mp4';
                $size = (int) $audio->getSize();
                $ext = strtolower((string) ($audio->getClientOriginalExtension() ?: $audio->extension() ?: 'm4a'));
                $filename = 'vn_'.time().'_'.uniqid().'.'.$ext;
                $targetPath = $uploadDir.'/'.$filename;
                $audio->move($uploadDir, $filename);

                if ($size === 0 && file_exists($targetPath)) {
                    $size = (int) filesize($targetPath);
                }

                if ($size <= 0) {
                    @unlink($targetPath);

                    return response()->json([
                        'status' => 'error',
                        'message' => 'Rekaman suara kosong. Pastikan mikrofon diizinkan lalu rekam kembali.',
                    ], 422);
                }

                $duration = max(1, (int) ($request->input('duration', 1)));
                $body = json_encode([
                    'url' => '/uploads/chat/'.$filename,
                    'name' => 'Voice Note',
                    'duration' => $duration,
                    'size' => $size,
                    'mime' => $mime,
                ], JSON_UNESCAPED_SLASHES);
            }
        }
        // 3. Handle Video Call Summary
        elseif ($type === 'video_call') {
            $durationSeconds = (int) $request->input('duration_seconds', 0);
            $minutes = floor($durationSeconds / 60);
            $seconds = $durationSeconds % 60;

            $body = json_encode([
                'call_status' => $request->input('call_status', 'completed'),
                'duration_seconds' => $durationSeconds,
                'duration_formatted' => sprintf('%02d:%02d', $minutes, $seconds),
                'room_id' => $request->input('room_id', 'room_'.$conversation->id),
            ], JSON_UNESCAPED_SLASHES);
        }

        if (empty($body)) {
            return response()->json(['status' => 'error', 'message' => 'Pesan atau berkas tidak boleh kosong.'], 422);
        }

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $userId,
            'body' => $body,
            'type' => $type,
        ]);

        $conversation->update(['last_message_at' => now()]);

        // Auto-Trigger SwapBot AI Facilitator Evaluation
        try {
            $swapBotService = app(SwapBotService::class);
            $botResult = $swapBotService->evaluate($conversation);
            if (! empty($botResult['should_send_message']) || ! empty($botResult['should_speak'])) {
                $botSenderId = ($conversation->user_two_id === $userId ? $conversation->user_one_id : $conversation->user_two_id);
                $botText = $botResult['message'] ?? $botResult['chat_message'] ?? '';
                $botResult['message'] = $botText;
                $botResult['chat_message'] = $botText;
                $botResult['should_speak'] = true;
                $botResult['should_send_message'] = true;

                Message::create([
                    'conversation_id' => $conversation->id,
                    'sender_id' => $botSenderId,
                    'body' => json_encode($botResult, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    'type' => 'swapbot',
                ]);
                $conversation->update(['last_message_at' => now()]);
            }
        } catch (\Throwable $e) {
            Log::warning('SwapBot auto-eval notice in API: '.$e->getMessage());
        }

        return response()->json([
            'status' => 'success',
            'data' => $message->load('sender'),
        ], 201);
    }
}
