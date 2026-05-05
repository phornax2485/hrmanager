<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Notifications\DatabaseNotification;

class NotificationRedirectController extends Controller
{
    public function __invoke(DatabaseNotification $notification): RedirectResponse
    {
        $user = auth()->user();

        abort_unless($user, 401);
        abort_unless($notification->notifiable_type === $user::class && (string) $notification->notifiable_id === (string) $user->getKey(), 403);

        if (! $notification->read_at) {
            $notification->markAsRead();
        }

        return redirect()->to($notification->data['url'] ?? url('/employee'));
    }
}
