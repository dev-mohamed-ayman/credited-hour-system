<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;

class NotificationController extends Controller
{
    /**
     * Mark the notification read and follow its link (used by the bell, the list and push clicks).
     */
    public function open(string $notification): RedirectResponse
    {
        /** @var Student $student */
        $student = auth('student')->user();
        $item = $student->notifications()->whereKey($notification)->first();

        if ($item === null) {
            return redirect()->route('student.notifications');
        }

        $item->markAsRead();
        $url = $item->data['url'] ?? null;

        return is_string($url) && str_starts_with($url, url('/'))
            ? redirect()->to($url)
            : redirect()->route('student.notifications');
    }
}
