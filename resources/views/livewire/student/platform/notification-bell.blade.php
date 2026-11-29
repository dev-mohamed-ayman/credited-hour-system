<div class="pf-bell dropdown" wire:poll.60s.visible x-data x-effect="window.studentApp?.setBadge({{ $unreadCount }})">
    <button class="pf-bell__btn" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="الإشعارات ({{ $unreadCount }} غير مقروء)">
        <i class="ti tabler-bell{{ $unreadCount > 0 ? '-ringing' : '' }}"></i>
        @if($unreadCount > 0)
            <span class="pf-bell__count">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
        @endif
    </button>
    <div class="dropdown-menu dropdown-menu-end pf-bell__menu p-0">
        <div class="pf-bell__head">
            <strong>الإشعارات</strong>
            @if($unreadCount > 0)
                <button type="button" class="btn btn-link btn-sm p-0" wire:click="markAllRead">تعليم الكل كمقروء</button>
            @endif
        </div>

        @include('livewire.student.platform.partials.push-prompt', ['compact' => true])

        <div class="pf-bell__list">
            @forelse($latest as $notification)
                @php($category = \App\Enums\StudentNotificationCategory::tryFrom($notification->data['category'] ?? '') ?? \App\Enums\StudentNotificationCategory::ANNOUNCEMENTS)
                <a href="{{ route('student.notifications.open', $notification->id) }}" class="pf-notice {{ $notification->read_at ? '' : 'is-unread' }}" wire:key="bell-{{ $notification->id }}">
                    <span class="pf-notice__icon bg-label-{{ $category->color() }}"><i class="ti {{ $category->icon() }}"></i></span>
                    <span class="pf-notice__text">
                        <strong>{{ $notification->data['title'] ?? '' }}</strong>
                        <small>{{ \Illuminate\Support\Str::limit($notification->data['body'] ?? '', 90) }}</small>
                        <time>{{ $notification->created_at->locale('ar')->diffForHumans() }}</time>
                    </span>
                </a>
            @empty
                <div class="pf-empty py-4">
                    <i class="ti tabler-bell-off fs-2 d-block mb-2"></i>
                    لا توجد إشعارات بعد
                </div>
            @endforelse
        </div>

        <a href="{{ route('student.notifications') }}" class="pf-bell__all">عرض كل الإشعارات</a>
    </div>
</div>
