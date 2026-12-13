<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MasterController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Api\v1\PracticeController;
use App\Http\Controllers\Api\v1\SwapBotController;
use App\Http\Controllers\WebAuthController;
use App\Models\Skill;
use App\Models\SwapSession;
use App\Models\User;
use App\Models\XpTransaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// ================= LANDING PAGE =================
Route::get('/', function () {
    if (Auth::check()) {
        /** @var User $user */
        $user = Auth::user();

        return $user->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('user.dashboard');
    }

    $stats = [
        'total_users' => User::where('role', 'user')->count(),
        'total_skills' => Skill::count(),
        'completed_swaps' => SwapSession::where('status', 'completed')->count(),
        'total_xp_awarded' => XpTransaction::sum('amount'),
    ];

    return view('landing', compact('stats'));
});

// ================= USER WEB AUTH & DASHBOARD =================
Route::get('/login', [WebAuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [WebAuthController::class, 'login']);
Route::get('/register', [WebAuthController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [WebAuthController::class, 'register']);
Route::get('/verify-code', [WebAuthController::class, 'showVerifyForm'])->name('verification.notice');
Route::post('/verify-code', [WebAuthController::class, 'verifyCode'])->name('verification.submit');
Route::post('/verify-code/resend', [WebAuthController::class, 'resendVerificationCode'])->name('verification.resend');
Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');

Route::get('/dashboard', [WebAuthController::class, 'dashboard'])
    ->middleware('auth')
    ->name('user.dashboard');

// Duolingo-style Skill Practice Arena
Route::get('/practice/questions', [PracticeController::class, 'getQuestions'])
    ->middleware('auth')
    ->name('user.practice.questions');

Route::post('/practice/claim-xp', [PracticeController::class, 'claimXp'])
    ->middleware('auth')
    ->name('user.practice.claim_xp');

Route::get('/discover', [WebAuthController::class, 'discover'])
    ->name('user.discover');

Route::get('/battle', [WebAuthController::class, 'battle'])
    ->name('user.battle');

Route::post('/battle/quick-add-skill', [WebAuthController::class, 'quickAddSkill'])
    ->name('user.battle.quickAddSkill');

Route::post('/battle/challenge', [WebAuthController::class, 'createChallenge'])
    ->name('user.battle.challenge');

Route::get('/battle/my-skills', [WebAuthController::class, 'battleMySkills'])
    ->name('user.battle.mySkills');

Route::get('/battle/opponents', [WebAuthController::class, 'battleOpponents'])
    ->name('user.battle.opponents');

Route::post('/battle/queue/join', [WebAuthController::class, 'battleQueueJoin'])
    ->name('user.battle.queueJoin');

Route::get('/battle/queue/status', [WebAuthController::class, 'battleQueueStatus'])
    ->name('user.battle.queueStatus');

Route::post('/battle/queue/cancel', [WebAuthController::class, 'battleQueueCancel'])
    ->name('user.battle.queueCancel');

Route::post('/battle/challenges/{id}/respond', [WebAuthController::class, 'battleChallengeRespond'])
    ->name('user.battle.challengeRespond');

Route::get('/battle/{id}/sync', [WebAuthController::class, 'battleSync'])
    ->name('user.battle.sync');

Route::post('/battle/{id}/answer', [WebAuthController::class, 'battleSubmitAnswer'])
    ->name('user.battle.submitAnswer');

Route::get('/chat', [WebAuthController::class, 'chat'])
    ->name('user.chat');

Route::get('/swaps', fn () => redirect()->route('user.chat'))
    ->name('swaps');

Route::get('/chat/messages/{id}', [WebAuthController::class, 'getChatMessages'])
    ->name('user.chat.messages');

Route::get('/chat/sidebar-sync', [WebAuthController::class, 'sidebarSync'])
    ->name('user.chat.sidebarSync');

Route::post('/chat/send', [WebAuthController::class, 'sendChatMessage'])
    ->name('user.chat.send');

Route::post('/chat/heartbeat', [WebAuthController::class, 'chatHeartbeat'])
    ->name('user.chat.heartbeat');
Route::post('/chat/offline', [WebAuthController::class, 'chatOffline'])
    ->name('user.chat.offline');

Route::get('/chat/video-call/ice-servers', [WebAuthController::class, 'getVideoCallIceServers'])
    ->name('user.chat.videoCallIceServers');

Route::post('/chat/video-call/initiate', [WebAuthController::class, 'initiateVideoCall'])
    ->name('user.chat.videoCallInitiate');

Route::get('/chat/video-call/incoming', [WebAuthController::class, 'checkIncomingCall'])
    ->name('user.chat.videoCallIncoming');

Route::get('/chat/video-call/{id}/status', [WebAuthController::class, 'getCallStatus'])
    ->name('user.chat.videoCallStatus');

Route::post('/chat/video-call/{id}/offer', [WebAuthController::class, 'updateVideoCallOffer'])
    ->name('user.chat.videoCallOffer');

Route::post('/chat/video-call/{id}/respond', [WebAuthController::class, 'respondVideoCall'])
    ->name('user.chat.videoCallRespond');

Route::post('/chat/video-call/{id}/ice-candidate', [WebAuthController::class, 'sendIceCandidate'])
    ->name('user.chat.videoCallCandidate');

Route::post('/chat/video-call/log', [WebAuthController::class, 'logVideoCall'])
    ->name('user.chat.videoCallLog');

Route::get('/mobile/video-call/{id}', [WebAuthController::class, 'mobileVideoCallRoom'])
    ->name('mobile.videoCallRoom');

Route::get('/chat/start/{userId}', [WebAuthController::class, 'startChat'])
    ->name('user.chat.start');

// SwapBot AI Facilitator & Learning Assistant
Route::post('/chat/{id}/swapbot/evaluate', [SwapBotController::class, 'evaluate'])
    ->name('user.chat.swapbot.evaluate');
Route::get('/chat/{id}/swapbot/notes', [SwapBotController::class, 'getNotes'])
    ->name('user.chat.swapbot.notes');
Route::post('/chat/{id}/swapbot/sync-schedule', [SwapBotController::class, 'syncSchedule'])
    ->name('user.chat.swapbot.syncSchedule');
Route::post('/chat/{id}/swapbot/complete-and-rate', [SwapBotController::class, 'completeAndRate'])
    ->name('user.chat.swapbot.completeAndRate');
Route::post('/chat/{id}/swapbot/battle/{battleId}/respond', [SwapBotController::class, 'respondBattle'])
    ->name('user.chat.swapbot.battle.respond');
Route::get('/chat/{id}/swapbot/battle/{battleId}/status', [SwapBotController::class, 'getBattleStatus'])
    ->name('user.chat.swapbot.battle.status');
Route::post('/chat/{id}/swapbot/battle/{battleId}/submit', [SwapBotController::class, 'submitBattleScore'])
    ->name('user.chat.swapbot.battle.submit');

Route::get('/profile', [WebAuthController::class, 'profile'])
    ->name('user.profile');

Route::post('/profile', [WebAuthController::class, 'updateProfile'])
    ->name('user.profile.update');

Route::post('/profile/password', [WebAuthController::class, 'changePassword'])
    ->middleware('auth')
    ->name('user.profile.changePassword');

Route::post('/profile/skills', [WebAuthController::class, 'addUserSkill'])
    ->name('user.profile.addSkill');

Route::delete('/profile/skills/{skillId}/{type}', [WebAuthController::class, 'removeUserSkill'])
    ->name('user.profile.removeSkill');

// ================= SWAP REQUESTS & NOTIFICATIONS =================
Route::post('/swaps/request', [WebAuthController::class, 'requestSwap'])
    ->name('user.swaps.request');

Route::post('/swaps/{id}/accept', [WebAuthController::class, 'acceptSwap'])
    ->name('user.swaps.accept');

Route::post('/swaps/{id}/reject', [WebAuthController::class, 'rejectSwap'])
    ->name('user.swaps.reject');

Route::get('/notifications/poll', [WebAuthController::class, 'pollNotifications'])
    ->name('user.notifications.poll');

Route::post('/notifications/mark-all-read', [WebAuthController::class, 'markAllNotificationsRead'])
    ->name('user.notifications.markAllRead');

Route::post('/notifications/{id}/read', [WebAuthController::class, 'markNotificationRead'])
    ->name('user.notifications.markRead');

// ================= ADMIN PANEL (AdminLTE 3 + Hotwire Turbo + AJAX) =================
Route::prefix('admin')->group(function () {
    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('admin.dashboard');

    // ===== MASTER DATA =====
    // Users
    Route::get('/users', [MasterController::class, 'users'])->name('admin.users');
    Route::post('/users/{id}/toggle', [MasterController::class, 'toggleUserStatus'])->name('admin.users.toggle');

    // Skill Categories
    Route::get('/categories', [MasterController::class, 'categories'])->name('admin.categories');
    Route::post('/categories', [MasterController::class, 'storeCategory'])->name('admin.categories.store');
    Route::put('/categories/{id}', [MasterController::class, 'updateCategory'])->name('admin.categories.update');
    Route::delete('/categories/{id}', [MasterController::class, 'deleteCategory'])->name('admin.categories.delete');

    // Skills
    Route::get('/skills', [MasterController::class, 'skills'])->name('admin.skills');
    Route::post('/skills', [MasterController::class, 'storeSkill'])->name('admin.skills.store');
    Route::post('/skills/{id}/toggle', [MasterController::class, 'toggleSkillStatus'])->name('admin.skills.toggle');

    // Badges
    Route::get('/badges', [MasterController::class, 'badges'])->name('admin.badges');
    Route::post('/badges', [MasterController::class, 'storeBadge'])->name('admin.badges.store');

    // Battle Questions
    Route::get('/questions', [MasterController::class, 'questions'])->name('admin.questions');
    Route::post('/questions', [MasterController::class, 'storeQuestion'])->name('admin.questions.store');
    Route::post('/questions/{id}/approve', [MasterController::class, 'approveQuestion'])->name('admin.questions.approve');

    // ===== TRANSAKSI =====
    Route::get('/matches', [TransactionController::class, 'matches'])->name('admin.matches');

    Route::get('/swaps', [TransactionController::class, 'swaps'])->name('admin.swaps');
    Route::post('/swaps/{id}/cancel', [TransactionController::class, 'cancelSwap'])->name('admin.swaps.cancel');

    Route::get('/meetings', [TransactionController::class, 'meetings'])->name('admin.meetings');

    Route::get('/battles', [TransactionController::class, 'battles'])->name('admin.battles');

    Route::get('/messages', [TransactionController::class, 'messages'])->name('admin.messages');

    Route::get('/xp-transactions', [TransactionController::class, 'xpTransactions'])->name('admin.xp_transactions');

    // ===== LAPORAN & AUDIT =====
    Route::get('/reports', [ReportController::class, 'reports'])->name('admin.reports');
    Route::post('/reports/{id}/resolve', [ReportController::class, 'resolveReport'])->name('admin.reports.resolve');
    Route::post('/reports/{id}/dismiss', [ReportController::class, 'dismissReport'])->name('admin.reports.dismiss');

    Route::get('/activity-days', [ReportController::class, 'activityDays'])->name('admin.activity_days');

    Route::get('/laporan/swaps', [ReportController::class, 'swapReport'])->name('admin.laporan.swaps');
    Route::get('/laporan/leaderboard', [ReportController::class, 'leaderboardReport'])->name('admin.laporan.leaderboard');
    Route::get('/ai-logs', [ReportController::class, 'aiLogs'])->name('admin.ai_logs');
});
