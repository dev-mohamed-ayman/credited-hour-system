<div class="pf-bell pf-chat">
    @if($hasAdvisor)
        <a href="{{ route('student.chat') }}" class="pf-bell__btn {{ $isActive ? 'is-active' : '' }}" aria-label="رسائل المرشد الأكاديمي ({{ $unreadCount }} غير مقروءة)" title="المرشد الأكاديمي">
            <i class="ti tabler-message-circle"></i>
            @if($unreadCount > 0)
                <span class="pf-bell__count">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
            @endif
        </a>
    @endif
</div>
