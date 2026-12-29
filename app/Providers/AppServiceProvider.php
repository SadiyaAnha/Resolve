<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use App\Models\Issue;
use App\Models\ContentReport;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        // Gives these views the unread count, so no view has to run a query.
        // A child view does not see its layout's data, so each one that needs it is listed.
        View::composer(['layouts.app', 'notifications.index'], function ($view) {
            $user = auth()->user();

            $view->with('unreadCount', $user
                ? $user->notifications()->where('is_read', false)->count()
                : 0);

            // Feature 22: the "Messages" badge. Admins have no direct messages.
            $view->with('unreadMessageCount', $user && ! $user->isAdmin() ? $user->receivedMessages()->unread()->count() : 0);

            // Feature 3: the admin's "Approvals" badge.
            $view->with('pendingApprovalCount', $user?->isAdmin() ? Issue::pendingApproval()->count() : 0);
            // Feature 17: the admin's "Moderation" badge.
            $view->with('pendingReportCount', $user?->isAdmin() ? ContentReport::pending()->count() : 0);
        });
    }
}
