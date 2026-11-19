<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class LeaderboardController extends Controller
{
    public function index(): JsonResponse
    {
        $topXp = User::where('is_active', 1)
            ->where('role', 'user')
            ->orderBy('xp', 'desc')
            ->limit(10)
            ->get(['id', 'name', 'username', 'avatar', 'level', 'xp', 'xp_tier', 'rating', 'total_swaps']);

        $topStreaks = User::where('is_active', 1)
            ->where('role', 'user')
            ->orderBy('streak_count', 'desc')
            ->limit(10)
            ->get(['id', 'name', 'username', 'avatar', 'streak_count', 'longest_streak', 'level', 'xp']);

        return response()->json([
            'status' => 'success',
            'data' => [
                'top_xp' => $topXp,
                'top_streaks' => $topStreaks,
            ],
        ]);
    }
}
