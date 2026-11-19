<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiLog;
use App\Models\Report;
use App\Models\SwapSession;
use App\Models\User;
use App\Models\UserActivityDay;
use App\Models\XpTransaction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    // ================= USER REPORTS & MODERASI =================
    public function reports(Request $request): View
    {
        $query = Report::with(['reporter', 'reported', 'session', 'handler']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $reports = $query->latest('created_at')->paginate(15);

        return view('admin.reports.reports', compact('reports'));
    }

    public function resolveReport(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $report = Report::findOrFail($id);
        $report->update([
            'status' => 'resolved',
            'handled_by' => auth()->id() ?? 1,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Laporan pelanggaran ditandai telah selesai ditangani (Resolved)',
            ]);
        }

        return back()->with('success', 'Laporan berhasil diselesaikan.');
    }

    public function dismissReport(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $report = Report::findOrFail($id);
        $report->update([
            'status' => 'dismissed',
            'handled_by' => auth()->id() ?? 1,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Laporan pelanggaran diabaikan (Dismissed)',
            ]);
        }

        return back()->with('success', 'Laporan berhasil diabaikan.');
    }

    // ================= USER ACTIVITY & STREAK =================
    public function activityDays(Request $request): View
    {
        $query = UserActivityDay::with('user');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $activities = $query->latest('activity_date')->paginate(20);

        return view('admin.reports.activity_days', compact('activities'));
    }

    // ================= LAPORAN STATISTIK SWAP =================
    public function swapReport(): View
    {
        $totalSwaps = SwapSession::count();
        $statusBreakdown = SwapSession::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $monthlySwaps = SwapSession::select(
            DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month'),
            DB::raw('count(*) as count')
        )
            ->groupBy('month')
            ->orderBy('month', 'desc')
            ->limit(6)
            ->get();

        return view('admin.reports.swaps_report', compact('totalSwaps', 'statusBreakdown', 'monthlySwaps'));
    }

    // ================= LAPORAN LEADERBOARD & XP =================
    public function leaderboardReport(): View
    {
        $topXpUsers = User::where('role', 'user')->orderBy('xp', 'desc')->limit(20)->get();

        $tierDistribution = User::where('role', 'user')
            ->select('xp_tier', DB::raw('count(*) as total'))
            ->groupBy('xp_tier')
            ->orderBy('xp_tier')
            ->get();

        $xpReasonBreakdown = XpTransaction::select('reason', DB::raw('sum(amount) as total_amount'), DB::raw('count(*) as total_tx'))
            ->groupBy('reason')
            ->get();

        return view('admin.reports.leaderboard_report', compact('topXpUsers', 'tierDistribution', 'xpReasonBreakdown'));
    }

    // ================= AI ENGINE LOGS =================
    public function aiLogs(Request $request): View
    {
        $query = AiLog::with(['user', 'skill', 'battle']);

        if ($request->filled('feature')) {
            $query->where('feature', $request->feature);
        }

        $logs = $query->latest('created_at')->paginate(20);

        $totalTokens = AiLog::sum('prompt_tokens') + AiLog::sum('completion_tokens');
        $successRate = AiLog::count() > 0 ? (AiLog::where('status', 'success')->count() / AiLog::count()) * 100 : 100;

        return view('admin.reports.ai_logs', compact('logs', 'totalTokens', 'successRate'));
    }
}
