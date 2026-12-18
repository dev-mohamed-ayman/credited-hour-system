{{--
    Shared top navigation.
    @param array $navItems  [['label','icon','url','active'(bool),'children'?=>[['label','icon','url','active']]]]
    @param string $portalName
    @param string $homeUrl
    @param string $userName
    @param string $userSubtitle
    @param array $userMenu  [['label','icon','url']]
    @param string $logoutUrl
    @param bool $notificationBell  (optional) show the student notification bell
    @param bool $chatButton  (optional) show the student's advisor chat shortcut
--}}
<header class="pf-topbar pf-no-print">
    <div class="pf-container pf-topbar__inner">
        <a href="{{ $homeUrl }}" class="pf-brand" aria-label="{{ $portalName }}">
            <img src="{{ asset('images/aboukir-logo.png') }}" alt="معاهد أبوقير العليا" class="pf-brand__full">
            <img src="{{ asset('images/logo-icon.png') }}" alt="" class="pf-brand__icon">
            <span class="pf-brand__label">{{ $portalName }}</span>
        </a>

        <nav class="pf-nav" aria-label="القائمة الرئيسية">
            @foreach($navItems as $item)
                @if(! empty($item['children']))
                    <div class="dropdown">
                        <button class="pf-nav__link dropdown-toggle {{ $item['active'] ? 'active' : '' }}" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="ti {{ $item['icon'] }}"></i> {{ $item['label'] }}
                        </button>
                        <ul class="dropdown-menu">
                            @foreach($item['children'] as $child)
                                <li><a class="dropdown-item {{ $child['active'] ? 'active' : '' }}" href="{{ $child['url'] }}" @if(! empty($child['target'])) target="{{ $child['target'] }}" @endif><i class="ti {{ $child['icon'] }}"></i> {{ $child['label'] }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <a href="{{ $item['url'] }}" class="pf-nav__link {{ $item['active'] ? 'active' : '' }}" @if($item['active']) aria-current="page" @endif>
                        <i class="ti {{ $item['icon'] }}"></i> {{ $item['label'] }}
                    </a>
                @endif
            @endforeach
        </nav>

        @if(! empty($chatButton))
            <livewire:student.platform.chat-button />
        @endif

        @if(! empty($notificationBell))
            <livewire:student.platform.notification-bell />
        @endif

        <div class="pf-user dropdown">
            <button class="pf-user__btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="حسابي">
                <span class="pf-user__name">{{ $userName }}</span>
                <span class="pf-avatar">{{ mb_substr($userName, 0, 1) }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="px-3 py-2">
                    <div class="fw-bold text-heading text-truncate">{{ $userName }}</div>
                    <small class="text-muted">{{ $userSubtitle }}</small>
                </li>
                <li><hr class="dropdown-divider"></li>
                @foreach($userMenu as $menuItem)
                    <li><a class="dropdown-item d-flex align-items-center gap-2" href="{{ $menuItem['url'] }}"><i class="ti {{ $menuItem['icon'] }}"></i> {{ $menuItem['label'] }}</a></li>
                @endforeach
                <li>
                    <form method="POST" action="{{ $logoutUrl }}">
                        @csrf
                        <button type="submit" class="dropdown-item d-flex align-items-center gap-2 text-danger"><i class="ti tabler-logout"></i> تسجيل الخروج</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
