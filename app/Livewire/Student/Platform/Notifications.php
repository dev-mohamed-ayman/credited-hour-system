<?php

namespace App\Livewire\Student\Platform;

use App\Enums\StudentNotificationCategory;
use App\Models\Student;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Notifications extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: false)]
    public bool $unreadOnly = false;

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    public function updatedUnreadOnly(): void
    {
        $this->resetPage();
    }

    public function markAllRead(): void
    {
        $this->student()->unreadNotifications()->update(['read_at' => now()]);
        $this->dispatch('student-notifications-read');
    }

    public function markRead(string $id): void
    {
        $this->student()->notifications()->whereKey($id)->first()?->markAsRead();
        $this->dispatch('student-notifications-read');
    }

    public function delete(string $id): void
    {
        $this->student()->notifications()->whereKey($id)->delete();
        $this->dispatch('student-notifications-read');
    }

    /**
     * Mute or unmute device (push) notifications of one category. In-app notifications are always kept.
     */
    public function togglePush(string $category): void
    {
        $type = StudentNotificationCategory::tryFrom($category);

        if ($type === null) {
            return;
        }

        $student = $this->student();
        $muted = collect($student->notification_preferences['muted'] ?? []);
        $muted = $muted->contains($type->value) ? $muted->reject(fn ($value) => $value === $type->value) : $muted->push($type->value);

        $student->forceFill(['notification_preferences' => ['muted' => $muted->values()->all()]])->saveQuietly();
    }

    public function render(): View
    {
        $student = $this->student();
        $category = StudentNotificationCategory::tryFrom($this->category);

        $notifications = $student->notifications()
            ->when($category, fn ($query) => $query->where('type', 'student.'.$category->value))
            ->when($this->unreadOnly, fn ($query) => $query->whereNull('read_at'))
            ->paginate(20);

        return view('livewire.student.platform.notifications', [
            'notifications' => $notifications,
            'categories' => StudentNotificationCategory::cases(),
            'filterCategories' => array_filter(StudentNotificationCategory::cases(), fn (StudentNotificationCategory $type) => $type !== StudentNotificationCategory::CHAT),
            'unreadCount' => $student->unreadNotifications()->count(),
            'student' => $student,
        ])->extends('student.layouts.platform', ['title' => 'الإشعارات'])->section('content');
    }

    private function student(): Student
    {
        return auth('student')->user();
    }
}
