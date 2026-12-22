<?php

namespace App\Livewire\Advisor\Chat;

use App\Models\AcademicAdvisor;
use App\Models\ChatConversation;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Sidebar link to the advisor's inbox with a live count of unread messages.
 */
class UnreadBadge extends Component
{
    public bool $isActive = false;

    public function mount(): void
    {
        $this->isActive = request()->routeIs('advisor.chat.*');
    }

    /**
     * @return array<string, string>
     */
    public function getListeners(): array
    {
        return ['echo-private:chat.advisor.'.$this->advisor()->id.',ChatMessageSent' => '$refresh'];
    }

    public function render(): View
    {
        $advisorId = $this->advisor()->id;

        return view('livewire.advisor.chat.unread-badge', [
            'unreadCount' => (int) ChatConversation::query()
                ->whereHas('student', fn ($query) => $query->where('academic_advisor_id', $advisorId))
                ->sum('advisor_unread_count'),
        ]);
    }

    private function advisor(): AcademicAdvisor
    {
        return auth('advisor')->user();
    }
}
