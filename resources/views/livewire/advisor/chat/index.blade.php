<div>
    <div class="row g-4 advisor-chat">
        <div class="col-lg-4 {{ $activeStudent ? 'd-none d-lg-block' : '' }}">
            <div class="card h-100 advisor-chat__panel">
                <div class="card-header border-bottom">
                    <h5 class="mb-3">رسائل الطلاب</h5>
                    <div class="input-group input-group-merge">
                        <span class="input-group-text"><i class="ti tabler-search"></i></span>
                        <input type="search" class="form-control" placeholder="ابحث بالاسم أو الكود…" wire:model.live.debounce.400ms="search">
                    </div>
                </div>

                <div class="advisor-chat__list">
                    @forelse($students as $item)
                        @php
                            $itemConversation = $item->chatConversation;
                            $itemUnread = $itemConversation?->advisor_unread_count ?? 0;
                            $latest = $itemConversation?->latestMessage;
                        @endphp
                        <a href="{{ route('advisor.chat.index', ['student' => $item->id]) }}"
                           wire:key="chat-student-{{ $item->id }}"
                           class="advisor-chat__item {{ $activeStudent?->id === $item->id ? 'is-active' : '' }}">
                            <div class="avatar flex-shrink-0">
                                <span class="avatar-initial rounded-circle bg-label-primary">{{ mb_substr($item->name, 0, 1) }}</span>
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <strong class="text-truncate">{{ $item->name }}</strong>
                                    @if($itemConversation?->last_message_at)
                                        <small class="text-muted flex-shrink-0">{{ $itemConversation->last_message_at->locale('ar')->shortRelativeDiffForHumans() }}</small>
                                    @endif
                                </div>
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <small class="text-muted text-truncate">
                                        @if($latest)
                                            {{ $latest->isFrom(\App\Enums\ChatParticipant::ADVISOR) ? 'أنت: ' : '' }}{{ $latest->preview() }}
                                        @else
                                            {{ $item->username }}
                                        @endif
                                    </small>
                                    @if($itemUnread > 0)
                                        <span class="badge bg-danger rounded-pill flex-shrink-0">{{ $itemUnread > 99 ? '99+' : $itemUnread }}</span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    @empty
                        <div class="text-center text-muted py-5">
                            <i class="ti tabler-users display-6 opacity-50"></i>
                            <p class="mt-2 mb-0">{{ $search !== '' ? 'لا توجد نتائج مطابقة.' : 'لا يوجد طلاب تحت إشرافك حاليًا.' }}</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-8 {{ $activeStudent ? '' : 'd-none d-lg-block' }}">
            <div class="card advisor-chat__panel advisor-chat__thread">
                @if($activeStudent)
                    <div class="card-header d-flex align-items-center gap-3 py-3 border-bottom">
                        <a href="{{ route('advisor.chat.index') }}" class="btn btn-icon btn-text-secondary rounded-pill d-lg-none" title="رجوع">
                            <i class="ti tabler-arrow-right"></i>
                        </a>
                        <div class="avatar">
                            <span class="avatar-initial rounded-circle bg-label-primary">{{ mb_substr($activeStudent->name, 0, 1) }}</span>
                        </div>
                        <div class="min-w-0">
                            <h6 class="mb-0 text-truncate">{{ $activeStudent->name }}</h6>
                            <small class="text-muted">{{ $activeStudent->username }}</small>
                        </div>
                    </div>

                    @include('partials.chat.thread', ['emptyText' => 'لا توجد رسائل بعد — ابدأ المحادثة مع الطالب.'])
                @else
                    <div class="chat-empty">
                        <i class="ti tabler-message-circle"></i>
                        <p class="mb-0">اختر طالبًا من القائمة لعرض المحادثة.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <style>
        .advisor-chat__panel { height: calc(100dvh - 11rem); min-height: 460px; display: flex; flex-direction: column; overflow: hidden; }
        .advisor-chat__list { overflow-y: auto; flex: 1 1 auto; }
        .advisor-chat__item { display: flex; gap: .75rem; align-items: center; padding: .75rem 1.25rem; color: inherit; text-decoration: none; border-bottom: 1px solid var(--bs-border-color); }
        .advisor-chat__item:hover { background: rgba(0, 0, 0, .03); }
        .advisor-chat__item.is-active { background: rgba(var(--bs-primary-rgb), .08); }
    </style>
</div>
