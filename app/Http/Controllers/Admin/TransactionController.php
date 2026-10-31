<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Battle;
use App\Models\Conversation;
use App\Models\MatchModel;
use App\Models\Message;
use App\Models\SwapMeeting;
use App\Models\SwapSession;
use App\Models\XpTransaction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    // ================= MATCHES =================
    public function matches(Request $request): View
    {
        $matches = MatchModel::with(['userA', 'userB', 'skillA', 'skillB'])
            ->latest('created_at')
            ->paginate(15);

        return view('admin.transactions.matches', compact('matches'));
    }

    // ================= SWAP SESSIONS =================
    public function swaps(Request $request): View
    {
        $query = SwapSession::with(['requester', 'partner', 'requesterSkill', 'partnerSkill', 'meetings']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $swaps = $query->latest('created_at')->paginate(15);

        return view('admin.transactions.swaps', compact('swaps'));
    }

    public function cancelSwap(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $swap = SwapSession::findOrFail($id);
        $swap->update([
            'status' => 'cancelled',
            'cancelled_by' => auth()->id() ?? 1,
            'cancel_reason' => 'user_cancelled',
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Sesi swap berhasil dibatalkan',
            ]);
        }

        return back()->with('success', 'Sesi swap berhasil dibatalkan.');
    }

    // ================= SWAP MEETINGS =================
    public function meetings(Request $request): View
    {
        $query = SwapMeeting::with(['swap.requester', 'swap.partner', 'teacher', 'learner', 'skill', 'videoCalls']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $meetings = $query->latest('scheduled_at')->paginate(15);

        return view('admin.transactions.meetings', compact('meetings'));
    }

    // ================= BATTLES =================
    public function battles(Request $request): View
    {
        $query = Battle::with(['player1', 'player2', 'skill', 'winner', 'rounds.question']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $battles = $query->latest('created_at')->paginate(15);

        return view('admin.transactions.battles', compact('battles'));
    }

    // ================= CHAT MESSAGES =================
    public function messages(Request $request): View
    {
        $conversations = Conversation::with(['userOne', 'userTwo'])
            ->withCount('messages')
            ->latest('last_message_at')
            ->get();

        $selectedConvId = $request->query('conversation_id', $conversations->first()?->id);
        $messages = collect();

        if ($selectedConvId) {
            $messages = Message::where('conversation_id', $selectedConvId)
                ->with('sender')
                ->latest('created_at')
                ->paginate(30);
        }

        return view('admin.transactions.messages', compact('conversations', 'selectedConvId', 'messages'));
    }

    // ================= XP TRANSACTIONS =================
    public function xpTransactions(Request $request): View
    {
        $query = XpTransaction::with('user');

        if ($request->filled('reason')) {
            $query->where('reason', $request->reason);
        }

        $transactions = $query->latest('created_at')->paginate(20);

        return view('admin.transactions.xp_transactions', compact('transactions'));
    }
}
