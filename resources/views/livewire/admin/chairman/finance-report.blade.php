<div>
    <style>
        .collections-table th, .collections-table td { white-space: nowrap; text-align: center; vertical-align: middle; padding: .7rem 1rem; }
        .collections-table thead th { background: rgba(var(--bs-primary-rgb), .06); color: var(--bs-heading-color); font-weight: 600; font-size: .8125rem; }
        .collections-table .row-label { text-align: start; font-weight: 500; color: var(--bs-heading-color); min-width: 180px; }
        .collections-table .total { background: rgba(var(--bs-primary-rgb), .1); color: var(--bs-primary); font-weight: 700; }
        .collections-table tfoot td, .collections-table tfoot th { border-top: 2px solid var(--bs-border-color); font-weight: 700; }
        .collections-table .empty { color: var(--bs-secondary-color); opacity: .55; }
        .category-card { cursor: pointer; transition: transform .15s ease, box-shadow .15s ease; border: 1px solid transparent; }
        .category-card:hover { transform: translateY(-2px); }
        .category-card.is-active { border-color: var(--bs-primary); }
        .share-bar { height: 10px; border-radius: 5px; overflow: hidden; display: flex; background: rgba(var(--bs-secondary-rgb), .15); }
        @media print {
            #layout-menu, #layout-navbar, .layout-footer, .no-print { display: none !important; }
            .card { box-shadow: none !important; break-inside: avoid; }
            .table { font-size: 10px; }
        }
    </style>

    @php
        $colors = ['registration' => 'primary', 'additional' => 'info', 'military_education' => 'success', 'other' => 'warning'];
        $icons = ['registration' => 'tabler-school', 'additional' => 'tabler-file-invoice', 'military_education' => 'tabler-shield', 'other' => 'tabler-dots-circle-horizontal'];
        $money = fn (float $value): string => abs($value) < 0.005 ? '—' : number_format($value, fmod(round($value, 2), 1) == 0 ? 0 : 2);
        $share = fn (float $value) => $report && $report['overall']['total'] > 0 ? round($value / $report['overall']['total'] * 100, 1) : 0;
        $active = $report ? ($report['categories'][$category] ?? $report['overall']) : null;
    @endphp

    {{-- Header --}}
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="mb-1 fw-bold text-heading">تقرير المتحصلات المالية</h4>
            <p class="mb-0 text-muted">
                <i class="icon-base ti tabler-calendar me-1"></i>من {{ $fromDate }} إلى {{ $toDate }}
            </p>
        </div>
        @if ($canExport && $report)
            <div class="d-flex gap-2 no-print">
                <button type="button" class="btn btn-label-success" wire:click="exportCsv">
                    <i class="icon-base ti tabler-file-spreadsheet me-1"></i> تصدير Excel
                </button>
                <button type="button" class="btn btn-label-secondary" onclick="window.print()">
                    <i class="icon-base ti tabler-printer me-1"></i> طباعة
                </button>
            </div>
        @endif
    </div>

    {{-- Filters --}}
    <div class="card mb-4 no-print">
        <div class="card-body py-3">
            <div class="row g-3 align-items-end">
                <div class="col-sm-6 col-lg-3">
                    <label for="fromDate" class="form-label small text-muted mb-1">من</label>
                    <input type="date" id="fromDate" wire:model.live="fromDate" class="form-control @error('fromDate') is-invalid @enderror">
                    @error('fromDate') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label for="toDate" class="form-label small text-muted mb-1">إلى</label>
                    <input type="date" id="toDate" wire:model.live="toDate" class="form-control @error('toDate') is-invalid @enderror">
                    @error('toDate') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-lg-6">
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        @foreach (['today' => 'اليوم', 'yesterday' => 'أمس', 'week' => 'هذا الأسبوع', 'month' => 'هذا الشهر', 'year' => 'هذه السنة'] as $preset => $presetLabel)
                            <button type="button" class="btn btn-sm btn-label-primary" wire:click="setRange('{{ $preset }}')">{{ $presetLabel }}</button>
                        @endforeach
                        <span wire:loading class="spinner-border spinner-border-sm text-primary ms-2" role="status"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($report)
        {{-- Overview --}}
        <div class="row g-4 mb-4">
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <span class="text-muted small">إجمالي المتحصلات</span>
                                <h3 class="mb-0 mt-1">{{ number_format($report['overall']['total'], 2) }} <small class="fs-6 text-muted">ج.م</small></h3>
                                <span class="small text-muted">{{ number_format($report['overall']['count']) }} حافظة مسددة</span>
                            </div>
                            <div class="avatar avatar-lg"><span class="avatar-initial rounded bg-label-primary"><i class="icon-base ti tabler-cash icon-32px"></i></span></div>
                        </div>

                        <div class="share-bar mb-3">
                            @foreach ($report['categories'] as $type => $item)
                                @if ($item['total'] > 0)
                                    <div class="bg-{{ $colors[$type] }}" style="width: {{ $share($item['total']) }}%" title="{{ $item['label'] }}"></div>
                                @endif
                            @endforeach
                        </div>

                        <ul class="list-unstyled mb-0 small">
                            @foreach ($report['categories'] as $type => $item)
                                <li class="d-flex align-items-center justify-content-between py-1" wire:key="legend-{{ $type }}">
                                    <span><span class="badge badge-dot bg-{{ $colors[$type] }} me-2"></span>{{ $item['label'] }}</span>
                                    <span class="fw-medium">{{ $share($item['total']) }}%</span>
                                </li>
                            @endforeach
                        </ul>

                        @if ($report['methods'] !== [])
                            <hr class="my-3">
                            <div class="d-flex flex-wrap gap-3 small">
                                @foreach ($report['methods'] as $method => $summary)
                                    <div class="d-flex align-items-center gap-2" wire:key="method-{{ $method }}">
                                        <i class="icon-base ti {{ $method === 'cash' ? 'tabler-coins' : 'tabler-credit-card' }} text-muted"></i>
                                        <span class="text-muted">{{ $summary['label'] }}</span>
                                        <span class="fw-medium">{{ number_format($summary['total'], 2) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="row g-4 h-100">
                    @foreach ($report['categories'] as $type => $item)
                        <div class="col-sm-6" wire:key="kpi-{{ $type }}">
                            <div class="card h-100 category-card {{ $category === $type ? 'is-active' : '' }}" wire:click="selectCategory('{{ $type }}')">
                                <div class="card-body d-flex align-items-center gap-3">
                                    <div class="avatar avatar-md flex-shrink-0">
                                        <span class="avatar-initial rounded bg-label-{{ $colors[$type] }}"><i class="icon-base ti {{ $icons[$type] }} icon-26px"></i></span>
                                    </div>
                                    <div class="flex-grow-1">
                                        <span class="text-muted small d-block">{{ $item['label'] }}</span>
                                        <h5 class="mb-0">{{ number_format($item['total'], 2) }}</h5>
                                        <span class="small text-muted">{{ number_format($item['count']) }} حافظة</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Pivot --}}
        <div class="card">
            <div class="card-header d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 py-3">
                <h5 class="card-title mb-0">التوزيع حسب التخصص والفرقة</h5>
                <ul class="nav nav-pills flex-wrap gap-1 no-print">
                    <li class="nav-item">
                        <button type="button" class="nav-link py-1 {{ $category === 'overall' ? 'active' : '' }}" wire:click="selectCategory('overall')">الإجمالي</button>
                    </li>
                    @foreach ($report['categories'] as $type => $item)
                        <li class="nav-item" wire:key="tab-{{ $type }}">
                            <button type="button" class="nav-link py-1 {{ $category === $type ? 'active' : '' }}" wire:click="selectCategory('{{ $type }}')">{{ $item['label'] }}</button>
                        </li>
                    @endforeach
                </ul>
            </div>

            @if ($active['count'] === 0)
                <div class="card-body text-center text-muted py-5">
                    <i class="icon-base ti tabler-receipt-off icon-32px d-block mb-2 opacity-50"></i>
                    لا توجد متحصلات في هذه الفترة.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover mb-0 collections-table">
                        <thead>
                            <tr>
                                <th class="row-label">التخصص</th>
                                @foreach ($report['levels'] as $levelName)
                                    <th>{{ $levelName }}</th>
                                @endforeach
                                <th class="total">الإجمالي</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['specializations'] as $specializationId => $specializationName)
                                <tr wire:key="row-{{ $specializationId }}">
                                    <td class="row-label">{{ $specializationName }}</td>
                                    @foreach ($report['levels'] as $levelId => $levelName)
                                        @php $value = $active['cells'][$specializationId][$levelId] ?? 0; @endphp
                                        <td @class(['empty' => abs($value) < 0.005])>{{ $money($value) }}</td>
                                    @endforeach
                                    <td class="total">{{ $money($active['row_totals'][$specializationId]) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th class="row-label">الإجمالي</th>
                                @foreach ($report['levels'] as $levelId => $levelName)
                                    <td>{{ $money($active['column_totals'][$levelId]) }}</td>
                                @endforeach
                                <td class="total">{{ $money($active['total']) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>

        <p class="small text-muted mt-3 mb-0">
            <i class="icon-base ti tabler-info-circle me-1"></i>
            المتحصلات = الحوافظ المسددة فعلياً (صافي المبلغ بعد الخصم) خلال الفترة حسب تاريخ السداد، موزعة على التخصص والفرقة المسجلين على الحافظة وقت إصدارها.
        </p>
    @endif
</div>
