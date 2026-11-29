<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StorePushSubscriptionRequest;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Registers / removes this browser's Web Push subscription for the signed-in student.
 */
class PushSubscriptionController extends Controller
{
    public function store(StorePushSubscriptionRequest $request): JsonResponse
    {
        $this->student()->updatePushSubscription(
            $request->string('endpoint')->toString(),
            $request->input('keys.p256dh'),
            $request->input('keys.auth'),
            $request->input('contentEncoding') ?: 'aes128gcm',
        );

        $request->session()->put('student_push_endpoint', $request->string('endpoint')->toString());

        return response()->json(['ok' => true]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->validate(['endpoint' => ['required', 'string', 'max:500']]);

        $this->student()->deletePushSubscription($request->string('endpoint')->toString());

        return response()->json(['ok' => true]);
    }

    private function student(): Student
    {
        return auth('student')->user();
    }
}
