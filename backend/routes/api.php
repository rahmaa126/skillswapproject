<?php

use App\Http\Controllers\Api\v1\AuthController;
use App\Http\Controllers\Api\v1\BattleController;
use App\Http\Controllers\Api\v1\ChatController;
use App\Http\Controllers\Api\v1\LeaderboardController;
use App\Http\Controllers\Api\v1\NotificationController;
use App\Http\Controllers\Api\v1\PracticeController;
use App\Http\Controllers\Api\v1\SkillController;
use App\Http\Controllers\Api\v1\SwapBotController;
use App\Http\Controllers\Api\v1\SwapController;
use App\Http\Controllers\WebAuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public Auth
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/verify-code', [AuthController::class, 'verifyCode']);
    Route::post('/auth/resend-code', [AuthController::class, 'resendCode']);

    // Public Master Data & Leaderboard
    Route::get('/categories', [SkillController::class, 'categories']);
    Route::get('/skills', [SkillController::class, 'index']);
    Route::get('/leaderboard', [LeaderboardController::class, 'index']);

    // Duolingo-style Skill Practice Arena
    Route::get('/practice/questions', [PracticeController::class, 'getQuestions']);
    Route::post('/practice/claim-xp', [PracticeController::class, 'claimXp']);

    // Protected Routes (Sanctum)
    Route::middleware('auth:sanctum')->group(function () {
        // Dashboard (Full summary parity with Web dashboard)
        Route::get('/dashboard', [SwapController::class, 'dashboard']);

        // Auth profile & Badges
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/user/profile', [AuthController::class, 'updateProfile']);
        Route::post('/user/password', [AuthController::class, 'changePassword']);
        Route::get('/user/badges', [AuthController::class, 'badges']);

        // Notifications
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead']);
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);

        // User Skills
        Route::get('/user/skills', [SkillController::class, 'userSkills']);
        Route::post('/user/skills', [SkillController::class, 'storeUserSkill']);
        Route::delete('/user/skills/{skillId}/{type}', [SkillController::class, 'destroyUserSkill']);

        // Discover & Swaps
        Route::get('/users/discover', [SwapController::class, 'discover']);
        Route::get('/matches', [SwapController::class, 'matches']);
        Route::get('/swaps', [SwapController::class, 'index']);
        Route::post('/swaps/request', [SwapController::class, 'requestSwap']);
        Route::post('/swaps/{id}/accept', [SwapController::class, 'acceptSwap']);
        Route::post('/swaps/{id}/reject', [SwapController::class, 'rejectSwap']);
        Route::post('/swaps/meetings/{meetingId}/finish', [SwapController::class, 'finishMeeting']);
        Route::post('/swaps/{id}/review', [SwapController::class, 'storeReview']);

        // 1v1 Battle Arena (Single Source of Truth + 60s + Accuracy/Speed Tie-Breaker)
        Route::get('/battles/my-skills', [BattleController::class, 'mySkills']);
        Route::get('/battles/opponents', [BattleController::class, 'opponents']);
        Route::get('/battles/challenges', [BattleController::class, 'challenges']);
        Route::post('/battles/challenges', [BattleController::class, 'challenge']);
        Route::post('/battles/challenges/{id}/respond', [BattleController::class, 'respondChallenge']);
        Route::get('/battles/history', [BattleController::class, 'history']);
        Route::post('/battles/challenge', [BattleController::class, 'challenge']);
        Route::post('/battles/queue/join', [BattleController::class, 'joinQueue']);
        Route::get('/battles/queue/status', [BattleController::class, 'queueStatus']);
        Route::post('/battles/queue/cancel', [BattleController::class, 'cancelQueue']);
        Route::get('/battles/{id}/sync', [BattleController::class, 'sync']);
        Route::get('/battles/{id}', [BattleController::class, 'show']);
        Route::post('/battles/{id}/answer', [BattleController::class, 'submitAnswer']);

        // Chat
        Route::get('/conversations', [ChatController::class, 'conversations']);
        Route::get('/conversations/{id}/messages', [ChatController::class, 'messages']);
        Route::post('/conversations/{id}/messages', [ChatController::class, 'sendMessage']);
        Route::post('/chat/heartbeat', [ChatController::class, 'heartbeat']);
        Route::post('/chat/offline', [ChatController::class, 'offline']);

        // Video Call Signaling (Parity with Web)
        Route::get('/chat/video-call/ice-servers', [WebAuthController::class, 'getVideoCallIceServers']);
        Route::post('/chat/video-call/initiate', [WebAuthController::class, 'initiateVideoCall']);
        Route::get('/chat/video-call/incoming', [WebAuthController::class, 'checkIncomingCall']);
        Route::get('/chat/video-call/{id}/status', [WebAuthController::class, 'getCallStatus']);
        Route::post('/chat/video-call/{id}/offer', [WebAuthController::class, 'updateVideoCallOffer']);
        Route::post('/chat/video-call/{id}/respond', [WebAuthController::class, 'respondVideoCall']);
        Route::post('/chat/video-call/{id}/ice-candidate', [WebAuthController::class, 'sendIceCandidate']);
        Route::post('/chat/video-call/{id}/room-url', [WebAuthController::class, 'getMobileVideoCallRoomUrl']);
        Route::post('/chat/video-call/log', [WebAuthController::class, 'logVideoCall']);

        // SwapBot AI Facilitator & Learning Assistant
        Route::post('/conversations/{id}/swapbot/evaluate', [SwapBotController::class, 'evaluate']);
        Route::get('/conversations/{id}/swapbot/notes', [SwapBotController::class, 'getNotes']);
        Route::post('/conversations/{id}/swapbot/sync-schedule', [SwapBotController::class, 'syncSchedule']);
        Route::post('/conversations/{id}/swapbot/complete-and-rate', [SwapBotController::class, 'completeAndRate']);
        Route::post('/conversations/{id}/swapbot/battle/{battleId}/respond', [SwapBotController::class, 'respondBattle']);
        Route::get('/conversations/{id}/swapbot/battle/{battleId}/status', [SwapBotController::class, 'getBattleStatus']);
        Route::post('/conversations/{id}/swapbot/battle/{battleId}/submit', [SwapBotController::class, 'submitBattleScore']);
    });
});
