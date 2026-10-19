<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifications.index', [
            'notifications' => $request->user()->notifications()->paginate(20),
        ]);
    }

    public function markAsRead(Request $request, string $notification): RedirectResponse
    {
        $ownedNotification = $request->user()->notifications()
            ->whereKey($notification)
            ->firstOrFail();
        $ownedNotification->markAsRead();

        return redirect()->route('notifications.index')
            ->with('success', 'Notification marked as read.');
    }
}
