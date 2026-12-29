<?php

namespace App\Livewire\Notifications;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationBell extends Component
{
    public bool $open = false;

    public function toggle(): void
    {
        $this->open = ! $this->open;
    }

    public function markRead(string $id): void
    {
        $notification = Auth::user()?->notifications()->where('id', $id)->first();
        if ($notification) {
            $notification->markAsRead();
            if (! empty($notification->data['action_url'])) {
                $this->redirect($notification->data['action_url']);
            }
        }
    }

    public function markAllRead(): void
    {
        Auth::user()?->unreadNotifications->markAsRead();
    }

    public function render()
    {
        $user = Auth::user();
        $unreadCount = $user ? $user->unreadNotifications()->count() : 0;
        $items = $user ? $user->notifications()->latest()->take(6)->get() : collect();

        return view('livewire.notifications.notification-bell', compact('unreadCount', 'items'));
    }
}
