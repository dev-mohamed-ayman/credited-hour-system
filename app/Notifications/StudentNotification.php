<?php

namespace App\Notifications;

use App\Enums\StudentNotificationCategory;
use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * A single student notification: always stored for the in-app bell, and pushed to the
 * student's devices unless they muted the category.
 *
 * The database copy is written synchronously so the bell works even without a queue
 * worker; only the push delivery is queued.
 */
class StudentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public StudentNotificationCategory $category,
        public string $title,
        public string $body,
        public ?string $url = null,
        public ?string $tag = null,
    ) {
        $this->afterCommit();
    }

    /**
     * @return array<int, string>
     */
    public function via(Student $notifiable): array
    {
        $channels = ['database'];

        if ($notifiable->wantsPushFor($this->category) && $this->hasPushSubscriptions($notifiable)) {
            $channels[] = WebPushChannel::class;
        }

        return $channels;
    }

    /**
     * Uses the subscriptions loaded with the recipients (StudentNotifier loads them for a
     * whole batch), so a broadcast to a course costs no query per student.
     */
    private function hasPushSubscriptions(Student $notifiable): bool
    {
        return $notifiable->relationLoaded('pushSubscriptions')
            ? $notifiable->pushSubscriptions->isNotEmpty()
            : $notifiable->pushSubscriptions()->exists();
    }

    /**
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    public function databaseType(object $notifiable): string
    {
        return 'student.'.$this->category->value;
    }

    /**
     * @return array{category: string, title: string, body: string, url: ?string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'category' => $this->category->value,
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
        ];
    }

    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->title)
            ->body($this->body)
            ->icon(asset('images/pwa/icon-192.png'))
            ->badge(asset('images/pwa/badge-96.png'))
            ->lang('ar')
            ->dir('rtl')
            ->tag($this->tag ?? $this->category->value.'-'.$this->id)
            ->data(['url' => route('student.notifications.open', $this->id)])
            ->options(['TTL' => 86400, 'urgency' => $this->category === StudentNotificationCategory::EXAMS ? 'high' : 'normal']);
    }
}
