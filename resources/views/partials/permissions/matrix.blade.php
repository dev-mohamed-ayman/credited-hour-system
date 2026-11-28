{{--
    Permission matrix shared by the user and role forms, laid out like the sidebar:
    menu → page → (access & buttons · page parts · table columns).

    @param array $menus                PermissionCatalog::byMenu()
    @param array $selectedPermissions  bound to wire:model="selectedPermissions"
    @param array $inheritedPermissions permissions already granted through roles (shown checked and locked)
--}}
@use('App\Support\PermissionCatalog')
@php
    $inheritedPermissions = $inheritedPermissions ?? [];
    $granted = array_flip([...$selectedPermissions, ...$inheritedPermissions]);
    $countOf = fn (array $permissions) => [count(array_intersect_key($permissions, $granted)), count($permissions)];
    $allPermissions = PermissionCatalog::flat();
    [$totalGranted, $totalPermissions] = $countOf($allPermissions);
    $badgeClass = fn (int $granted, int $total) => $granted === $total ? 'bg-label-success' : ($granted > 0 ? 'bg-label-warning' : 'bg-label-secondary');
@endphp

<div x-data="{ search: '', expanded: {} }">
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div class="input-group input-group-merge" style="max-width: 360px;">
            <span class="input-group-text"><i class="ti tabler-search"></i></span>
            <input type="text" class="form-control" x-model.debounce.200ms="search" placeholder="ابحث عن صفحة أو زرار أو عمود...">
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="badge bg-label-primary">{{ $totalGranted }} / {{ $totalPermissions }} صلاحية</span>
            <button type="button" class="btn btn-sm btn-label-secondary" x-on:click="$root.querySelectorAll('[data-module]').forEach(el => expanded[el.dataset.module] = true)">فتح الكل</button>
            <button type="button" class="btn btn-sm btn-label-secondary" x-on:click="expanded = {}">طي الكل</button>
        </div>
    </div>

    @foreach ($menus as $menuLabel => $menuModules)
        @php
            $menuPermissions = [];
            foreach ($menuModules as $module) {
                foreach ($module['groups'] as $permissions) {
                    $menuPermissions += $permissions;
                }
            }
            [$menuGranted, $menuCount] = $countOf($menuPermissions);
            $menuSearchText = mb_strtolower($menuLabel.' '.implode(' ', array_column($menuModules, 'label')).' '.implode(' ', array_column($menuPermissions, 'label')));
            $menuId = 'menu-'.md5($menuLabel);
        @endphp
        <div class="mb-4" wire:key="{{ $menuId }}" x-show="search === '' || @js($menuSearchText).includes(search.toLowerCase())">
            <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mb-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="ti tabler-folder text-primary"></i>
                    <h6 class="mb-0 fw-bold text-heading">{{ $menuLabel }}</h6>
                    <span class="badge {{ $badgeClass($menuGranted, $menuCount) }}">{{ $menuGranted }} / {{ $menuCount }}</span>
                </div>
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" id="{{ $menuId }}-all"
                           @checked($menuGranted === $menuCount)
                           wire:change="toggleMenuPermissions(@js($menuLabel), $event.target.checked)">
                    <label class="form-check-label small" for="{{ $menuId }}-all">كل القسم</label>
                </div>
            </div>

            <div class="d-flex flex-column gap-2">
                @foreach ($menuModules as $moduleKey => $module)
                    @php
                        $modulePermissions = array_merge(...array_values($module['groups']));
                        [$moduleGranted, $moduleCount] = $countOf($modulePermissions);
                        $moduleSearchText = mb_strtolower($menuLabel.' '.$module['label'].' '.implode(' ', array_column($modulePermissions, 'label')));
                    @endphp
                    <div class="card border shadow-none" wire:key="matrix-{{ $moduleKey }}" data-module="{{ $moduleKey }}"
                         x-show="search === '' || @js($moduleSearchText).includes(search.toLowerCase())">
                        <div class="card-header bg-light py-2 d-flex align-items-center justify-content-between gap-2 cursor-pointer"
                             x-on:click="expanded['{{ $moduleKey }}'] = ! expanded['{{ $moduleKey }}']">
                            <div class="d-flex align-items-center gap-2">
                                <i class="ti" :class="(expanded['{{ $moduleKey }}'] || search !== '') ? 'tabler-chevron-down' : 'tabler-chevron-left'"></i>
                                <span class="fw-medium text-heading">{{ $module['label'] }}</span>
                                <span class="badge {{ $badgeClass($moduleGranted, $moduleCount) }}">{{ $moduleGranted }} / {{ $moduleCount }}</span>
                            </div>
                            <div class="form-check mb-0" x-on:click.stop>
                                <input class="form-check-input" type="checkbox" id="all-{{ $moduleKey }}"
                                       @checked($moduleGranted === $moduleCount)
                                       wire:change="toggleModulePermissions('{{ $moduleKey }}', $event.target.checked)">
                                <label class="form-check-label small" for="all-{{ $moduleKey }}">كل الصفحة</label>
                            </div>
                        </div>

                        <div class="card-body pt-3" x-show="expanded['{{ $moduleKey }}'] || search !== ''" x-cloak>
                            <div class="row g-4">
                                @foreach ($module['groups'] as $group => $permissions)
                                    @php
                                        [$groupGranted, $groupCount] = $countOf($permissions);
                                    @endphp
                                    <div class="col-12 {{ count($module['groups']) > 1 ? 'col-xl-'.intdiv(12, count($module['groups'])) : '' }}">
                                        <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mb-3">
                                            <span class="fw-medium small text-muted">
                                                <i class="ti {{ PermissionCatalog::groupIcon($group) }} me-1"></i>
                                                {{ PermissionCatalog::groupLabel($group) }}
                                            </span>
                                            <div class="form-check mb-0">
                                                <input class="form-check-input" type="checkbox" id="all-{{ $moduleKey }}-{{ $group }}"
                                                       @checked($groupGranted === $groupCount)
                                                       wire:change="toggleModulePermissions('{{ $moduleKey }}', $event.target.checked, '{{ $group }}')">
                                                <label class="form-check-label small" for="all-{{ $moduleKey }}-{{ $group }}">الكل</label>
                                            </div>
                                        </div>
                                        <div class="d-flex flex-column gap-2">
                                            @foreach ($permissions as $permissionName => $permission)
                                                @php
                                                    $isInherited = in_array($permissionName, $inheritedPermissions, true);
                                                    $inputId = 'perm-'.str_replace('.', '-', $permissionName);
                                                @endphp
                                                <div wire:key="perm-{{ $permissionName }}"
                                                     x-show="search === '' || @js(mb_strtolower($menuLabel.' '.$module['label'].' '.$permission['label'])).includes(search.toLowerCase())">
                                                    <div class="form-check">
                                                        @if ($isInherited)
                                                            <input class="form-check-input" type="checkbox" id="{{ $inputId }}" checked disabled>
                                                            <label class="form-check-label text-body" for="{{ $inputId }}">
                                                                {{ $permission['label'] }}
                                                                <span class="badge bg-label-info ms-1" title="ممنوحة من خلال الدور">من الدور</span>
                                                            </label>
                                                        @else
                                                            <input class="form-check-input" type="checkbox" value="{{ $permissionName }}" id="{{ $inputId }}" wire:model.live="selectedPermissions">
                                                            <label class="form-check-label text-body" for="{{ $inputId }}">{{ $permission['label'] }}</label>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
