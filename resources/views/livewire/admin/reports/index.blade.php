<div>
    <style>
        .report-tile { transition: transform .15s ease, border-color .15s ease; border: 1px solid var(--bs-border-color); }
        .report-tile:hover { transform: translateY(-2px); border-color: var(--bs-primary); }
        .report-tile .report-tile-title { color: var(--bs-heading-color); }
    </style>

    <div class="mb-4">
        <h4 class="mb-1 fw-bold text-heading">التقارير</h4>
        <p class="mb-0 text-muted">كل تقارير السيستم في مكان واحد، وكل تقرير بيظهر حسب صلاحياتك.</p>
    </div>

    @foreach ($groups as $group)
        <div class="mb-4" wire:key="group-{{ $loop->index }}">
            <div class="d-flex align-items-center gap-2 mb-3">
                <div class="avatar avatar-sm"><span class="avatar-initial rounded bg-label-{{ $group['color'] }}"><i class="icon-base ti {{ $group['icon'] }}"></i></span></div>
                <h5 class="mb-0">{{ $group['title'] }}</h5>
                <span class="badge bg-label-secondary">{{ count($group['reports']) }}</span>
            </div>
            <div class="row g-3">
                @foreach ($group['reports'] as $report)
                    <div class="col-sm-6 col-xl-4" wire:key="report-{{ $loop->parent->index }}-{{ $loop->index }}">
                        <a href="{{ route($report['route'], $report['params']) }}" class="card h-100 shadow-none report-tile text-body">
                            <div class="card-body d-flex gap-3">
                                <div class="avatar flex-shrink-0">
                                    <span class="avatar-initial rounded bg-label-{{ $group['color'] }}"><i class="icon-base ti {{ $report['icon'] }} icon-22px"></i></span>
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="fw-semibold report-tile-title">{{ $report['title'] }}</span>
                                        @if ($report['new'] ?? false)
                                            <span class="badge bg-label-success" style="font-size: .65rem">جديد</span>
                                        @endif
                                    </div>
                                    <p class="small text-muted mb-0">{{ $report['description'] }}</p>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
