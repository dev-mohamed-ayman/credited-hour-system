<?php

namespace App\Policies;

use App\Models\AcademicAdvisor;
use App\Models\ChatConversation;
use App\Models\Student;
use Illuminate\Contracts\Auth\Authenticatable;

class ChatConversationPolicy
{
    /**
     * Only the student who owns the conversation and the student's current advisor take part in it.
     */
    public function participate(Authenticatable $user, ChatConversation $conversation): bool
    {
        return match (true) {
            $user instanceof Student => (int) $conversation->student_id === (int) $user->id,
            $user instanceof AcademicAdvisor => $user->is_active !== false && $conversation->isAdvisedBy($user),
            default => false,
        };
    }
}
