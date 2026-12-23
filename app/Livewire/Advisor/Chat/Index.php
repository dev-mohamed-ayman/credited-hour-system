<?php

namespace App\Livewire\Advisor\Chat;

use App\Enums\ChatParticipant;
use App\Livewire\Concerns\InteractsWithChat;
use App\Models\AcademicAdvisor;
use App\Models\ChatConversation;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The advisor's inbox: their students ordered by the latest message, and the open conversation.
 */
class Index extends Component
{
    use InteractsWithChat;

    public const STUDENTS_LIMIT = 60;

    #[Url(except: null)]
    public ?int $student = null;

    #[Url(except: '')]
    public string $search = '';

    #[Locked]
    public ?int $conversationId = null;

    public function mount(): void
    {
        if ($this->student === null) {
            return;
        }

        $student = $this->advisor()->students()->find($this->student);

        if ($student === null) {
            $this->student = null;

            return;
        }

        $conversation = $this->chatService()->conversationFor($student);
        $this->conversationId = $conversation->id;
        $this->chatService()->markRead($conversation, ChatParticipant::ADVISOR);
    }

    /**
     * @return array<string, string>
     */
    public function getListeners(): array
    {
        return [
            'echo-private:chat.advisor.'.$this->advisor()->id.',ChatMessageSent' => 'onChatMessage',
            ...$this->conversationListeners($this->chatConversation()),
        ];
    }

    public function render(): View
    {
        $advisor = $this->advisor();
        $search = trim($this->search);

        $students = $advisor->students()
            ->select(['id', 'name', 'username', 'academic_advisor_id'])
            ->with(['chatConversation.latestMessage'])
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%")))
            ->orderByDesc(ChatConversation::query()->select('last_message_at')->whereColumn('student_id', 'students.id'))
            ->orderBy('name')
            ->limit(self::STUDENTS_LIMIT)
            ->get();

        $conversation = $this->chatConversation();

        return view('livewire.advisor.chat.index', [
            ...$this->threadData(),
            'students' => $students,
            'activeStudent' => $conversation?->student,
        ])->extends('advisor.layouts.app')->section('content');
    }

    protected function chatConversation(): ?ChatConversation
    {
        if ($this->conversationId === null) {
            return null;
        }

        return once(function () {
            $conversation = ChatConversation::query()->with('student')->find($this->conversationId);

            return $conversation !== null && $conversation->isAdvisedBy($this->advisor()) ? $conversation : null;
        });
    }

    protected function chatParticipant(): ChatParticipant
    {
        return ChatParticipant::ADVISOR;
    }

    protected function chatUser(): Authenticatable
    {
        return $this->advisor();
    }

    protected function attachmentRouteName(): string
    {
        return 'advisor.chat.attachment';
    }

    private function advisor(): AcademicAdvisor
    {
        return auth('advisor')->user();
    }
}
