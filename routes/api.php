<?php

use App\Http\Controllers\Api\v1\AuthController;
use App\Http\Controllers\Api\v1\BattleController;
use App\Http\Controllers\Api\v1\ChatController;
use App\Http\Controllers\Api\v1\LeaderboardController;
use App\Http\Controllers\Api\v1\SkillController;
use App\Http\Controllers\Api\v1\SwapController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public Auth
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);

    // Public Master Data & Leaderboard
    Route::get('/categories', [SkillController::class, 'categories']);
    Route::get('/skills', [SkillController::class, 'index']);
    Route::get('/leaderboard', [LeaderboardController::class, 'index']);

    // Protected Routes (Sanctum)
    Route::middleware('auth:sanctum')->group(function () {
        // Auth profile
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // User Skills
        Route::get('/user/skills', [SkillController::class, 'userSkills']);
        Route::post('/user/skills', [SkillController::class, 'storeUserSkill']);
        Route::delete('/user/skills/{skillId}/{type}', [SkillController::class, 'destroyUserSkill']);

        // Swaps & Meetings
        Route::get('/matches', [SwapController::class, 'matches']);
        Route::get('/swaps', [SwapController::class, 'index']);
        Route::post('/swaps/request', [SwapController::class, 'requestSwap']);
        Route::post('/swaps/{id}/accept', [SwapController::class, 'acceptSwap']);
        Route::post('/swaps/{id}/reject', [SwapController::class, 'rejectSwap']);
        Route::post('/swaps/meetings/{meetingId}/finish', [SwapController::class, 'finishMeeting']);
        Route::post('/swaps/{id}/review', [SwapController::class, 'storeReview']);

        // 1v1 Battle Arena
        Route::post('/battles/queue/join', [BattleController::class, 'joinQueue']);
        Route::get('/battles/queue/status', [BattleController::class, 'queueStatus']);
        Route::post('/battles/queue/cancel', [BattleController::class, 'cancelQueue']);
        Route::get('/battles/{id}', [BattleController::class, 'show']);
        Route::post('/battles/{id}/answer', [BattleController::class, 'submitAnswer']);

        // Chat
        Route::get('/conversations', [ChatController::class, 'conversations']);
        Route::get('/conversations/{id}/messages', [ChatController::class, 'messages']);
        Route::post('/conversations/{id}/messages', [ChatController::class, 'sendMessage']);
    });
});
