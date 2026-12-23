@php
    $settingsSections = \App\Support\SettingsNavigation::visibleFor(auth()->user());
    $activeSettingsSection = collect($settingsSections)->firstWhere('active', true);
@endphp

@if ($activeSettingsSection)
    <style>
        .settings-shell .settings-sections { flex-wrap: nowrap; overflow-x: auto; scrollbar-width: thin; }
        .settings-shell .settings-sections .nav-link { white-space: nowrap; display: flex; align-items: center; gap: .4rem; }
        .settings-shell .settings-pages { flex-wrap: nowrap; overflow-x: auto; scrollbar-width: thin; border-top: 1px solid var(--bs-border-color); }
        .settings-shell .settings-pages .nav-link { white-space: nowrap; display: flex; align-items: center; gap: .35rem; color: var(--bs-secondary-color); border-bottom: 2px solid transparent; border-radius: 0; padding: .85rem 1rem; }
        .settings-shell .settings-pages .nav-link:hover { color: var(--bs-primary); }
        .settings-shell .settings-pages .nav-link.active { color: var(--bs-primary); border-bottom-color: var(--bs-primary); font-weight: 600; background: transparent; }
    </style>

    <div class="card mb-4 settings-shell" data-settings-shell>
        <div class="card-body pb-3">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="avatar flex-shrink-0">
                    <span class="avatar-initial rounded bg-label-primary"><i class="icon-base ti tabler-settings icon-22px"></i></span>
                </div>
                <div>
                    <h5 class="mb-0 fw-bold">الإعدادات</h5>
                    <small class="text-muted">كل إعدادات السيستم في مكان واحد — اختار القسم ثم الصفحة.</small>
                </div>
            </div>

            <ul class="nav nav-pills settings-sections gap-1" role="tablist">
                @foreach ($settingsSections as $section)
                    <li class="nav-item">
                        <a href="{{ route($section['pages'][0]['route']) }}"
                           class="nav-link {{ $section['active'] ? 'active' : '' }}"
                           @if ($section['active']) aria-current="page" @endif>
                            <i class="icon-base ti {{ $section['icon'] }} icon-18px"></i>
                            <span>{{ $section['title'] }}</span>
                            @if (count($section['pages']) > 1)
                                <span class="badge rounded-pill {{ $section['active'] ? 'bg-white text-primary' : 'bg-label-secondary' }}">{{ count($section['pages']) }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>

        @if (count($activeSettingsSection['pages']) > 1)
            <ul class="nav settings-pages px-3">
                @foreach ($activeSettingsSection['pages'] as $page)
                    <li class="nav-item">
                        <a href="{{ route($page['route']) }}"
                           class="nav-link {{ $page['active'] ? 'active' : '' }}"
                           @if ($page['active']) aria-current="page" @endif>
                            <i class="icon-base ti {{ $page['icon'] }} icon-16px"></i>
                            <span>{{ $page['title'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endif
