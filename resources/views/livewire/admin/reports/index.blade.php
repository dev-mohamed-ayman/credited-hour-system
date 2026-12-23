<div
    x-data="{
        tab: '{{ $groups->first() ? 'group-0' : '' }}',
        search: '',
        init() {
            const fromHash = window.location.hash.slice(1);
            if (fromHash && this.$refs[fromHash]) { this.tab = fromHash; }
        },
        open(key) {
            this.tab = key;
            this.search = '';
            history.replaceState(null, '', '#' + key);
        },
        matches(text) {
            return text.toLowerCase().includes(this.search.trim().toLowerCase());
        },
        get searching() { return this.search.trim() !== ''; },
        anyMatch(texts) { return texts.some((text) => this.matches(text)); },
        texts: @js($groups->map(fn (array $group) => array_map(fn (array $report) => $report['title'].' '.$report['description'], $group['reports']))->all()),
    }"
>
    <style>
        [x-cloak] { display: none !important; }
        .reports-hub .reports-tabs { flex-wrap: nowrap; overflow-x: auto; scrollbar-width: thin; }
        .reports-hub .reports-tabs .nav-link { white-space: nowrap; display: flex; align-items: center; gap: .45rem; }
        .reports-hub .report-tile { transition: transform .15s ease, border-color .15s ease, box-shadow .15s ease; border: 1px solid var(--bs-border-color); }
        .reports-hub .report-tile:hover { transform: translateY(-2px); border-color: var(--bs-primary); box-shadow: 0 .25rem .75rem rgba(0, 0, 0, .06); }
        .reports-hub .report-tile .report-tile-title { color: var(--bs-heading-color); }
        .reports-hub .report-tile .report-tile-arrow { opacity: 0; transition: opacity .15s ease; }
        .reports-hub .report-tile:hover .report-tile-arrow { opacity: 1; }
    </style>

    <div class="reports-hub">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div>
                <h4 class="mb-1 fw-bold text-heading">التقارير</h4>
                <p class="mb-0 text-muted">اختار القسم من التابات، أو ابحث باسم التقرير.</p>
            </div>
            <div class="input-group input-group-merge" style="max-width: 320px">
                <span class="input-group-text"><i class="icon-base ti tabler-search"></i></span>
                <input type="search" class="form-control" placeholder="ابحث عن تقرير..." x-model="search" aria-label="ابحث عن تقرير">
            </div>
        </div>

        <div class="card">
            <div class="card-header border-bottom pb-0" x-show="!searching">
                <ul class="nav nav-pills reports-tabs gap-1 pb-3" role="tablist">
                    @foreach ($groups as $group)
                        <li class="nav-item" role="presentation" wire:key="tab-{{ $loop->index }}">
                            <button type="button" role="tab" class="nav-link"
                                    :class="{ 'active': tab === 'group-{{ $loop->index }}' }"
                                    :aria-selected="tab === 'group-{{ $loop->index }}'"
                                    x-on:click="open('group-{{ $loop->index }}')">
                                <i class="icon-base ti {{ $group['icon'] }} icon-18px"></i>
                                <span>{{ $group['title'] }}</span>
                                <span class="badge rounded-pill"
                                      :class="tab === 'group-{{ $loop->index }}' ? 'bg-white text-primary' : 'bg-label-{{ $group['color'] }}'">{{ count($group['reports']) }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="card-body pt-4">
                <div x-show="searching" x-cloak class="mb-3 text-muted small">
                    نتائج البحث عن "<span class="fw-semibold" x-text="search"></span>" في كل الأقسام
                </div>

                @foreach ($groups as $group)
                    <div role="tabpanel" x-ref="group-{{ $loop->index }}" wire:key="group-{{ $loop->index }}"
                         x-show="searching ? anyMatch(texts[{{ $loop->index }}]) : tab === 'group-{{ $loop->index }}'"
                         @if (! $loop->first) x-cloak @endif>
                        <div class="d-flex align-items-center gap-2 mb-3" x-show="searching">
                            <div class="avatar avatar-xs"><span class="avatar-initial rounded bg-label-{{ $group['color'] }}"><i class="icon-base ti {{ $group['icon'] }} icon-14px"></i></span></div>
                            <h6 class="mb-0">{{ $group['title'] }}</h6>
                        </div>
                        <div class="row g-3" :class="{ 'mb-4': searching }">
                            @foreach ($group['reports'] as $report)
                                <div class="col-sm-6 col-xl-4" wire:key="report-{{ $loop->parent->index }}-{{ $loop->index }}"
                                     x-show="matches(@js($report['title'].' '.$report['description']))">
                                    <a href="{{ route($report['route'], $report['params']) }}" class="card h-100 shadow-none report-tile text-body">
                                        <div class="card-body d-flex gap-3">
                                            <div class="avatar flex-shrink-0">
                                                <span class="avatar-initial rounded bg-label-{{ $group['color'] }}"><i class="icon-base ti {{ $report['icon'] }} icon-22px"></i></span>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="d-flex align-items-center gap-2 mb-1">
                                                    <span class="fw-semibold report-tile-title">{{ $report['title'] }}</span>
                                                    @if ($report['new'] ?? false)
                                                        <span class="badge bg-label-success" style="font-size: .65rem">جديد</span>
                                                    @endif
                                                </div>
                                                <p class="small text-muted mb-0">{{ $report['description'] }}</p>
                                            </div>
                                            <i class="icon-base ti tabler-chevron-left text-primary align-self-center report-tile-arrow"></i>
                                        </div>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <div x-show="searching && ! texts.flat().some((text) => matches(text))" x-cloak
                     class="text-center text-muted py-5">
                    <i class="icon-base ti tabler-file-search icon-32px d-block mb-2"></i>
                    مفيش تقرير بالاسم ده.
                </div>
            </div>
        </div>
    </div>
</div>
