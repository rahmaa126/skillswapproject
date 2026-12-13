<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\BattleChallenge;
use App\Models\Notification;
use App\Models\SwapSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Get user notifications list, incoming swap confirmations, and unread count.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $notifications = Notification::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->limit(30)
            ->get();

        $pendingSwaps = SwapSession::where('partner_id', $userId)
            ->where('status', 'pending')
            ->with(['requester', 'partnerSkill', 'requesterSkill'])
            ->latest('id')
            ->get();

        $pendingChallenges = BattleChallenge::where('opponent_id', $userId)
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->with(['challenger', 'skill'])
            ->latest('id')
            ->get();

        $unreadCount = $pendingSwaps->count()
            + $pendingChallenges->count()
            + Notification::where('user_id', $userId)
                ->where('is_read', 0)
                ->count();

        return response()->json([
            'status' => 'success',
            'unread_count' => $unreadCount,
            'pending_swaps' => $pendingSwaps,
            'pending_challenges' => $pendingChallenges,
            'data' => $notifications,
        ]);
    }

    /**
     * Mark all notifications as read for current user.
     */
    public function markAllRead(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        Notification::where('user_id', $userId)
            ->where('is_read', 0)
            ->update(['is_read' => 1]);

        return response()->json([
            'status' => 'success',
            'message' => 'Semua notifikasi telah ditandai dibaca.',
        ]);
    }

    /**
     * Mark single notification as read.
     */
    public function markRead(Request $request, int $id): JsonResponse
    {
        $userId = $request->user()->id;

        $notification = Notification::where('user_id', $userId)
            ->where('id', $id)
            ->firstOrFail();

        $notification->update(['is_read' => 1]);

        return response()->json([
            'status' => 'success',
            'message' => 'Notifikasi ditandai dibaca.',
            'data' => $notification,
        ]);
    }
}
