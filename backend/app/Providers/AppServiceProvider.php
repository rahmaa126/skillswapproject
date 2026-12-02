<?php

namespace App\Providers;

use App\Models\BattleChallenge;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Notification;
use App\Models\SwapSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('user.*', function ($view): void {
            if (Auth::check()) {
                /** @var \App\Models\User $authUser */
                $authUser = Auth::user();
                $authUser->syncDailyStreakStatus();
                $userId = (int) $authUser->id;

                $pendingLevelUpNotif = Notification::where('user_id', $userId)
                    ->where('type', 'level_up')
                    ->where('is_read', 0)
                    ->latest('id')
                    ->first();

                $pendingSwapRequests = SwapSession::where('partner_id', $userId)
                    ->where('status', 'pending')
                    ->with(['requester', 'partnerSkill', 'requesterSkill'])
                    ->latest('id')
                    ->get();

                $pendingBattleChallenges = BattleChallenge::where('opponent_id', $userId)
                    ->where('status', 'pending')
                    ->where('expires_at', '>', now())
                    ->with(['challenger', 'skill'])
                    ->latest('id')
                    ->get();

                $userNotifications = Notification::where('user_id', $userId)
                    ->latest('id')
                    ->limit(15)
                    ->get();

                $unreadNotifsCount = $pendingSwapRequests->count()
                    + $pendingBattleChallenges->count()
                    + Notification::where('user_id', $userId)
                        ->where('is_read', 0)
                        ->count();

                $convIds = Conversation::where('user_one_id', $userId)
                    ->orWhere('user_two_id', $userId)
                    ->pluck('id');

                $unreadChatCount = $convIds->isNotEmpty()
                    ? Message::whereIn('conversation_id', $convIds)
                        ->where('sender_id', '!=', $userId)
                        ->whereNull('read_at')
                        ->count()
                    : 0;

                $view->with([
                    'pendingSwapRequests' => $pendingSwapRequests,
                    'pendingBattleChallenges' => $pendingBattleChallenges,
                    'pendingLevelUpNotif' => $pendingLevelUpNotif,
                    'userNotifications' => $userNotifications,
                    'unreadNotifsCount' => $unreadNotifsCount,
                    'unreadChatCount' => $unreadChatCount,
                ]);
            } else {
                $view->with([
                    'pendingSwapRequests' => collect(),
                    'pendingBattleChallenges' => collect(),
                    'pendingLevelUpNotif' => null,
                    'userNotifications' => collect(),
                    'unreadNotifsCount' => 0,
                    'unreadChatCount' => 0,
                ]);
            }
        });
    }
}
