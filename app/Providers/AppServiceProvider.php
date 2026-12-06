<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
        });
    }
}
