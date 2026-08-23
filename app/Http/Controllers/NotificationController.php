<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SystemNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()
            ->receivedNotifications()
            ->latest()
            ->paginate(20);

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $request->user()->receivedNotifications()->where('is_read', false)->count(),
        ]);
    }

    public function markAsRead(Request $request, SystemNotification $notification): RedirectResponse
    {
        $this->authorize('markAsRead', $notification);

        if (! $notification->is_read) {
            $notification->update(['is_read' => true]);
        }

        return redirect()->route('notifications.index')->with('success', 'Notification marked as read.');
    }

    public function destroy(Request $request, SystemNotification $notification): RedirectResponse
    {
        $this->authorize('delete', $notification);
        $notification->delete();

        return redirect()->route('notifications.index')->with('success', 'Notification deleted.');
    }
}
