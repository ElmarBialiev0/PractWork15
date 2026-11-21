<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController
{
    // Список уведомлений
    public function index()
    {
        $notifications = auth()->user()
            ->notifications()
            ->latest()
            ->paginate(10);

        return view('notifications.index', [
            'notifications' => $notifications
        ]);
    }

    // Отметить уведомление прочитанным
    public function markAsRead($id)
    {
        $notification = auth()->user()
            ->notifications()
            ->where('id', $id)
            ->firstOrFail();

        $notification->markAsRead();

        return redirect()
            ->route('notifications.index')
            ->with('success', 'Уведомление отмечено как прочитанное!');
    }
}
