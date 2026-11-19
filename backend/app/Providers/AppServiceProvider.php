<?php

namespace App\Providers;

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
                $userId = (int) Auth::id();

                $pendingSwapRequests = SwapSession::where('partner_id', $userId)
                    ->where('status', 'pending')
                    ->with(['requester', 'partnerSkill', 'requesterSkill'])
                    ->latest('id')
                    ->get();

                $userNotifications = Notification::where('user_id', $userId)
                    ->latest('id')
                    ->limit(15)
                    ->get();

                $unreadNotifsCount = $pendingSwapRequests->count() + Notification::where('user_id', $userId)
                    ->where('is_read', 0)
                    ->count();

                $view->with([
                    'pendingSwapRequests' => $pendingSwapRequests,
                    'userNotifications' => $userNotifications,
                    'unreadNotifsCount' => $unreadNotifsCount,
                ]);
            } else {
                $view->with([
                    'pendingSwapRequests' => collect(),
                    'userNotifications' => collect(),
                    'unreadNotifsCount' => 0,
                ]);
            }
        });
    }
}
