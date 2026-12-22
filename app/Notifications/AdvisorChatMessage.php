<?php

namespace App\Notifications;

use App\Enums\StudentNotificationCategory;
use App\Models\ChatMessage;
use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Device push for a new advisor message. It is not stored in the notifications bell:
 * the chat screen and its own unread counter already track the message.
 */
class AdvisorChatMessage extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ChatMessage $message)
    {
        $this->afterCommit();
    }

    /**
     * @return array<int, string>
     */
    public function via(Student $notifiable): array
    {
        if (! $notifiable->wantsPushFor(StudentNotificationCategory::CHAT) || ! $notifiable->pushSubscriptions()->exists()) {
            return [];
        }

        return [WebPushChannel::class];
    }

    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        $advisorName = $this->message->advisorSender?->name ?? 'المرشد الأكاديمي';

        return (new WebPushMessage)
            ->title('رسالة من '.$advisorName)
            ->body($this->message->preview())
            ->icon(asset('images/pwa/icon-192.png'))
            ->badge(asset('images/pwa/badge-96.png'))
            ->lang('ar')
            ->dir('rtl')
            ->tag('advisor-chat')
            ->renotify()
            ->data(['url' => route('student.chat')])
            ->options(['TTL' => 86400, 'urgency' => 'high']);
    }
}
