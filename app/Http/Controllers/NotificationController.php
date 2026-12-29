<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()
            ->notifications()
            ->with('issue.currentAssignment')
            ->latest('id')
            ->paginate(20);

        return view('notifications.index', ['notifications' => $notifications]);
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        // Searching through the user's own notifications means another user's id gives a 404.
        $record = $request->user()->notifications()->with('issue')->findOrFail($notification);
        $record->markAsRead();

        // Feature 19: the notification itself knows where it leads.
        if ($destination = $record->destinationFor($request->user())) {
            return redirect()->to($destination);
        }

        return redirect()
            ->route('notifications.index')
            ->with('warning', 'You no longer have access to that issue.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->notifications()->where('is_read', false)->update(['is_read' => true]);

        return back()->with('success', 'All notifications marked as read.');
    }
}
