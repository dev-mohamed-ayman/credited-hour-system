<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('exams:close-expired')->everyMinute()->withoutOverlapping();
Schedule::command('notifications:exams')->everyFiveMinutes()->withoutOverlapping();
Schedule::call(fn () => \Illuminate\Notifications\DatabaseNotification::query()->where('created_at', '<', now()->subMonths(6))->delete())->daily()->name('prune-student-notifications');
Schedule::command('queue:work --stop-when-empty --max-time=55 --tries=3')->everyMinute()->withoutOverlapping()->runInBackground();
