<?php

namespace App\Livewire\Student\Platform;

use App\Models\Student;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Top-bar bell: unread counter and the latest notifications, refreshed by polling.
 */
class NotificationBell extends Component
{
    public const LATEST_LIMIT = 6;

    public function markAllRead(): void
    {
        $this->student()->unreadNotifications()->update(['read_at' => now()]);
        $this->dispatch('student-notifications-read');
    }

    #[On('student-notifications-read')]
    public function refreshCounter(): void {}

    public function render(): View
    {
        $student = $this->student();

        return view('livewire.student.platform.notification-bell', [
            'unreadCount' => $student->unreadNotifications()->count(),
            'latest' => $student->notifications()->limit(self::LATEST_LIMIT)->get(),
        ]);
    }

    private function student(): Student
    {
        return auth('student')->user();
    }
}
