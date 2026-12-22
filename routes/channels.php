<?php

use App\Models\AcademicAdvisor;
use App\Models\ChatConversation;
use App\Models\Student;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Gate;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('chat.student.{studentId}', function ($user, int $studentId) {
    return $user instanceof Student && (int) $user->id === $studentId;
}, ['guards' => ['student']]);

Broadcast::channel('chat.advisor.{advisorId}', function ($user, int $advisorId) {
    return $user instanceof AcademicAdvisor && (int) $user->id === $advisorId;
}, ['guards' => ['advisor']]);

Broadcast::channel('chat.conversation.{conversation}', function ($user, ChatConversation $conversation) {
    return Gate::forUser($user)->allows('participate', $conversation);
}, ['guards' => ['student', 'advisor']]);
