<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiLog;
use App\Models\Battle;
use App\Models\Report;
use App\Models\Skill;
use App\Models\SwapMeeting;
use App\Models\SwapSession;
use App\Models\User;
use App\Models\XpTransaction;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_users' => User::count(),
            'active_swaps' => SwapSession::whereIn('status', ['pending', 'accepted', 'ongoing'])->count(),
            'completed_swaps' => SwapSession::where('status', 'completed')->count(),
            'total_battles' => Battle::count(),
            'total_skills' => Skill::count(),
            'total_meetings' => SwapMeeting::count(),
            'pending_reports' => Report::where('status', 'open')->count(),
            'total_xp_awarded' => XpTransaction::sum('amount'),
            'ai_tokens_used' => AiLog::sum('prompt_tokens') + AiLog::sum('completion_tokens'),
        ];

        $recentBattles = Battle::with(['player1', 'player2', 'skill', 'winner'])
            ->latest()
            ->limit(5)
            ->get();

        $recentSwaps = SwapSession::with(['requester', 'partner', 'requesterSkill', 'partnerSkill'])
            ->latest()
            ->limit(5)
            ->get();

        $topUsers = User::orderBy('xp', 'desc')
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentBattles', 'recentSwaps', 'topUsers'));
    }
}
