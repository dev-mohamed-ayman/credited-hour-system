<?php

namespace App\Console\Commands;

use App\Services\StudentNotifier;
use Illuminate\Console\Command;

class SendExamNotifications extends Command
{
    /**
     * @var string
     */
    protected $signature = 'notifications:exams';

    /**
     * @var string
     */
    protected $description = 'Send exam start/closing reminders and after-close result notifications to students';

    public function handle(StudentNotifier $notifier): int
    {
        $sent = $notifier->sendScheduledExamNotifications();

        $this->info("Start reminders: {$sent['start']}, closing reminders: {$sent['closing']}, results: {$sent['results']}.");

        return self::SUCCESS;
    }
}
