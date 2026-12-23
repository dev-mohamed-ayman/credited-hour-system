<?php

namespace App\Livewire\Student\Platform;

use App\Enums\ChatParticipant;
use App\Livewire\Concerns\InteractsWithChat;
use App\Models\ChatConversation;
use App\Models\Student;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The student's chat with their academic advisor.
 */
class AdvisorChat extends Component
{
    use InteractsWithChat;

    #[Locked]
    public ?int $conversationId = null;

    public function mount(): void
    {
        $student = $this->student();

        if ($student->academic_advisor_id === null) {
            return;
        }

        $conversation = $this->chatService()->conversationFor($student);
        $this->conversationId = $conversation->id;
        $this->chatService()->markRead($conversation, ChatParticipant::STUDENT);
    }

    /**
     * @return array<string, string>
     */
    public function getListeners(): array
    {
        return [
            'echo-private:chat.student.'.$this->student()->id.',ChatMessageSent' => 'onChatMessage',
            ...$this->conversationListeners($this->chatConversation()),
        ];
    }

    public function render(): View
    {
        $student = $this->student()->loadMissing('academicAdvisor:id,name,is_active');

        return view('livewire.student.platform.advisor-chat', [
            ...$this->threadData(),
            'advisor' => $student->academic_advisor_id !== null ? $student->academicAdvisor : null,
        ])->extends('student.layouts.platform', ['title' => 'المرشد الأكاديمي'])->section('content');
    }

    protected function chatConversation(): ?ChatConversation
    {
        if ($this->conversationId === null || $this->student()->academic_advisor_id === null) {
            return null;
        }

        return once(fn () => ChatConversation::query()
            ->with('student')
            ->where('student_id', $this->student()->id)
            ->find($this->conversationId));
    }

    protected function chatParticipant(): ChatParticipant
    {
        return ChatParticipant::STUDENT;
    }

    protected function chatUser(): Authenticatable
    {
        return $this->student();
    }

    protected function attachmentRouteName(): string
    {
        return 'student.chat.attachment';
    }

    private function student(): Student
    {
        return auth('student')->user();
    }
}
