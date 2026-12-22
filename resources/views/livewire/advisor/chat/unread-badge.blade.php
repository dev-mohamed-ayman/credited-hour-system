<li class="menu-item {{ $isActive ? 'active' : '' }}">
    <a href="{{ route('advisor.chat.index') }}" class="menu-link">
        <i class="menu-icon icon-base ti tabler-messages"></i>
        <div data-i18n="رسائل الطلاب">رسائل الطلاب</div>
        @if($unreadCount > 0)
            <div class="badge bg-danger rounded-pill ms-auto">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</div>
        @endif
    </a>
</li>
