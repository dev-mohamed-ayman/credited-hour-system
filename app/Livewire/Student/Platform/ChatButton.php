<?php

namespace App\Livewire\Student\Platform;

use App\Models\Student;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Top-bar shortcut to the advisor chat with a live unread counter.
 */
class ChatButton extends Component
{
    public bool $isActive = false;

    public function mount(): void
    {
        $this->isActive = request()->routeIs('student.chat');
    }

    /**
     * @return array<string, string>
     */
    public function getListeners(): array
    {
        return ['echo-private:chat.student.'.$this->student()->id.',ChatMessageSent' => '$refresh'];
    }

    public function render(): View
    {
        $student = $this->student();

        return view('livewire.student.platform.chat-button', [
            'hasAdvisor' => $student->academic_advisor_id !== null,
            'unreadCount' => $this->isActive ? 0 : (int) $student->chatConversation()->value('student_unread_count'),
        ]);
    }

    private function student(): Student
    {
        return auth('student')->user();
    }
}
