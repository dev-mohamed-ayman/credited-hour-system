<div>
    <style>
        .stats-table { --stats-accent: var(--bs-primary-rgb); }
        .stats-table th, .stats-table td { white-space: nowrap; text-align: center; vertical-align: middle; padding: .7rem 1rem; }
        .stats-table thead th { background: rgba(var(--stats-accent), .06); color: var(--bs-heading-color); font-weight: 600; font-size: .8125rem; border-bottom: 1px solid var(--bs-border-color); }
        .stats-table thead tr.dept-row th { font-size: .875rem; }
        .stats-table thead tr.status-row th { font-weight: 500; color: var(--bs-secondary-color); background: rgba(var(--stats-accent), .03); }
        .stats-table .metric { text-align: start; font-weight: 500; color: var(--bs-heading-color); min-width: 230px; }
        .stats-table .total { background: rgba(var(--stats-accent), .1); color: rgb(var(--stats-accent)); font-weight: 700; }
        .stats-table .empty { color: var(--bs-secondary-color); opacity: .55; }
        .stats-table .dept-start { border-inline-start: 2px solid var(--bs-border-color); }
        .stats-card-accent { border-top: 3px solid rgb(var(--stats-accent)); }
        @media print {
            #layout-menu, #layout-navbar, .layout-footer, .no-print { display: none !important; }
            .card { box-shadow: none !important; break-inside: avoid; }
            .stats-table { font-size: 10px; }
            .table-responsive { overflow: visible !important; }
        }
    </style>

    @php
        $rows = $table['rows'];
        $columns = $table['columns'];
        $total = fn (string $metric) => $rows[$metric]['total'] ?? null;
        $percent = fn (?float $part, ?float $whole) => $whole > 0 ? min(100, round($part / $whole * 100, 1)) : 0;
        $format = function (float $value, string $format): string {
            if (abs($value) < 0.005) {
                return '—';
            }

            return $format === 'money'
                ? number_format($value, fmod(round($value, 2), 1) == 0 ? 0 : 2)
                : number_format($value);
        };

        $sections = [
            ['title' => 'أعداد الطلاب', 'icon' => 'tabler-users', 'color' => 'primary', 'metrics' => ['total_students', 'enrolled_students']],
            ['title' => 'التسجيل والساعات', 'icon' => 'tabler-clipboard-check', 'color' => 'info', 'metrics' => ['registered_students', 'approved_students', 'pending_students', 'registered_hours', 'approved_hours']],
            ['title' => 'المصاريف الدراسية', 'icon' => 'tabler-school', 'color' => 'success', 'unit' => 'ج.م', 'metrics' => ['study_due', 'study_paid', 'study_discount', 'study_remaining']],
            ['title' => 'المصاريف الأخرى والمحافظ', 'icon' => 'tabler-wallet', 'color' => 'warning', 'unit' => 'ج.م', 'metrics' => ['other_due', 'other_paid', 'other_discount', 'other_remaining', 'wallet_balance']],
        ];

        $hasGroups = collect($columns)->contains(fn ($column) => $column['group'] !== null);
        $specializationGroups = collect($columns)->groupBy('group', preserveKeys: true);
        $isLevelTab = $levelTab !== \App\Livewire\Admin\Chairman\SemesterStats::ALL_LEVELS;
        $currentYear = $years->firstWhere('id', $yearId)?->year;
        $currentSemester = \App\Enums\Semester::tryFrom((string) $semester)?->label();

        $studyNet = ($total('study_due') ?? 0) - ($total('study_discount') ?? 0);
    @endphp

    {{-- Header --}}
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="mb-1 fw-bold text-heading">إحصائيات الترم</h4>
            <p class="mb-0 text-muted">
                <i class="icon-base ti tabler-calendar me-1"></i>{{ $currentYear }} · {{ $currentSemester }}
                <span class="mx-1">·</span>{{ $isLevelTab ? $table['levels'][(int) $levelTab] : 'كل الفرق' }}
            </p>
        </div>
        @if ($canExport)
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
                    <label for="yearId" class="form-label small text-muted mb-1">السنة الدراسية</label>
                    <select wire:model.live="yearId" id="yearId" class="form-select">
                        @foreach ($years as $year)
                            <option value="{{ $year->id }}">{{ $year->year }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label for="semester" class="form-label small text-muted mb-1">الترم</label>
                    <select wire:model.live="semester" id="semester" class="form-select">
                        @foreach (\App\Enums\Semester::cases() as $semesterCase)
                            <option value="{{ $semesterCase->value }}">{{ $semesterCase->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label for="specializationId" class="form-label small text-muted mb-1">التخصص</label>
                    <select wire:model.live="specializationId" id="specializationId" class="form-select">
                        <option value="">كل التخصصات</option>
                        @foreach ($allSpecializations as $specialization)
                            <option value="{{ $specialization->id }}">{{ $specialization->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-3 text-lg-end">
                    <span wire:loading class="text-primary small">
                        <span class="spinner-border spinner-border-sm me-1" role="status"></span> جاري التحديث...
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- KPIs --}}
    <div class="row g-4 mb-4">
        @if ($total('total_students') !== null)
            <div class="col-sm-6 col-xl-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="text-muted small">إجمالي الطلاب</span>
                                <h4 class="mb-0 mt-1">{{ number_format($total('total_students')) }}</h4>
                            </div>
                            <div class="avatar"><span class="avatar-initial rounded bg-label-primary"><i class="icon-base ti tabler-users icon-26px"></i></span></div>
                        </div>
                        <div class="d-flex justify-content-between small mt-3 mb-1">
                            <span class="text-muted">مقيد</span>
                            <span class="fw-medium">{{ number_format($total('enrolled_students')) }} ({{ $percent($total('enrolled_students'), $total('total_students')) }}%)</span>
                        </div>
                        <div class="progress" style="height: 6px">
                            <div class="progress-bar bg-primary" style="width: {{ $percent($total('enrolled_students'), $total('total_students')) }}%"></div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if ($total('registered_students') !== null)
            <div class="col-sm-6 col-xl-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="text-muted small">المسجلين في الترم</span>
                                <h4 class="mb-0 mt-1">{{ number_format($total('registered_students')) }}</h4>
                            </div>
                            <div class="avatar"><span class="avatar-initial rounded bg-label-info"><i class="icon-base ti tabler-clipboard-list icon-26px"></i></span></div>
                        </div>
                        <div class="d-flex justify-content-between small mt-3 mb-1">
                            <span class="text-muted">{{ number_format($total('registered_hours')) }} ساعة مسجلة</span>
                            <span class="fw-medium">{{ number_format($total('pending_students')) }} بانتظار الاعتماد</span>
                        </div>
                        <div class="progress" style="height: 6px">
                            <div class="progress-bar bg-info" style="width: {{ $percent($total('approved_hours'), $total('registered_hours')) }}%"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="text-muted small">نسبة السداد</span>
                                <h4 class="mb-0 mt-1">{{ $percent($total('approved_students'), $total('registered_students')) }}%</h4>
                            </div>
                            <div class="avatar"><span class="avatar-initial rounded bg-label-success"><i class="icon-base ti tabler-circle-check icon-26px"></i></span></div>
                        </div>
                        <div class="d-flex justify-content-between small mt-3 mb-1">
                            <span class="text-muted">طلاب مسددين</span>
                            <span class="fw-medium">{{ number_format($total('approved_students')) }} من {{ number_format($total('registered_students')) }}</span>
                        </div>
                        <div class="progress" style="height: 6px">
                            <div class="progress-bar bg-success" style="width: {{ $percent($total('approved_students'), $total('registered_students')) }}%"></div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if ($total('study_due') !== null)
            <div class="col-sm-6 col-xl-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="text-muted small">المحصل دراسياً (ج.م)</span>
                                <h4 class="mb-0 mt-1">{{ number_format($total('study_paid')) }}</h4>
                            </div>
                            <div class="avatar"><span class="avatar-initial rounded bg-label-warning"><i class="icon-base ti tabler-cash icon-26px"></i></span></div>
                        </div>
                        <div class="d-flex justify-content-between small mt-3 mb-1">
                            <span class="text-muted">متبقي {{ number_format($total('study_remaining')) }}</span>
                            <span class="fw-medium">{{ $percent($total('study_paid'), $studyNet) }}%</span>
                        </div>
                        <div class="progress" style="height: 6px">
                            <div class="progress-bar bg-warning" style="width: {{ $percent($total('study_paid'), $studyNet) }}%"></div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Level tabs --}}
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3 no-print">
        <ul class="nav nav-pills flex-wrap gap-1" role="tablist">
            <li class="nav-item">
                <button type="button" class="nav-link {{ $isLevelTab ? '' : 'active' }}" wire:click="selectLevel('all')">
                    <i class="icon-base ti tabler-layout-grid me-1"></i> ملخص كل الفرق
                </button>
            </li>
            @foreach ($table['levels'] as $levelId => $levelName)
                <li class="nav-item" wire:key="tab-{{ $levelId }}">
                    <button type="button" class="nav-link {{ (string) $levelId === $levelTab ? 'active' : '' }}" wire:click="selectLevel('{{ $levelId }}')">
                        {{ $levelName }}
                    </button>
                </li>
            @endforeach
        </ul>
        @if ($isLevelTab)
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="byStudyStatus" wire:model.live="byStudyStatus">
                <label class="form-check-label" for="byStudyStatus">تقسيم حسب حالة القيد</label>
            </div>
        @endif
    </div>

    {{-- Stat sections --}}
    @if ($columns === [])
        <div class="card"><div class="card-body text-center text-muted py-5">لا توجد فرق أو تخصصات لعرضها.</div></div>
    @endif

    @foreach ($sections as $section)
        @php $sectionRows = array_intersect_key($rows, array_flip($section['metrics'])); @endphp
        @continue($sectionRows === [] || $columns === [])

        <div class="card mb-4 stats-card-accent" style="--stats-accent: var(--bs-{{ $section['color'] }}-rgb)" wire:key="section-{{ $section['icon'] }}">
            <div class="card-header d-flex align-items-center gap-3 py-3">
                <div class="avatar avatar-sm"><span class="avatar-initial rounded bg-label-{{ $section['color'] }}"><i class="icon-base ti {{ $section['icon'] }}"></i></span></div>
                <h5 class="card-title mb-0">{{ $section['title'] }}</h5>
                @isset($section['unit'])
                    <span class="badge bg-label-secondary ms-auto">القيم بالجنيه المصري</span>
                @endisset
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 stats-table" style="--stats-accent: var(--bs-{{ $section['color'] }}-rgb)">
                    <thead>
                        @if ($hasGroups)
                            <tr class="dept-row">
                                <th rowspan="2" class="metric">البيان</th>
                                @foreach ($specializationGroups as $groupName => $groupColumns)
                                    <th colspan="{{ $groupColumns->count() }}" class="dept-start">{{ $groupName }}</th>
                                @endforeach
                                <th rowspan="2" class="total">الإجمالي</th>
                            </tr>
                            <tr class="status-row">
                                @foreach ($columns as $column)
                                    <th class="{{ $loop->first || $columns[$loop->index - 1]['group'] !== $column['group'] ? 'dept-start' : '' }}">{{ $column['label'] }}</th>
                                @endforeach
                            </tr>
                        @else
                            <tr>
                                <th class="metric">البيان</th>
                                @foreach ($columns as $column)
                                    <th>{{ $column['label'] }}</th>
                                @endforeach
                                <th class="total">الإجمالي</th>
                            </tr>
                        @endif
                    </thead>
                    <tbody>
                        @foreach ($sectionRows as $metric => $row)
                            <tr wire:key="row-{{ $metric }}">
                                <td class="metric">{{ $row['label'] }}</td>
                                @foreach ($columns as $column)
                                    @php $value = $row['cells'][$column['key']]; @endphp
                                    <td @class([
                                        'empty' => abs($value) < 0.005,
                                        'dept-start' => $hasGroups && ($loop->first || $columns[$loop->index - 1]['group'] !== $column['group']),
                                    ])>{{ $format($value, $row['format']) }}</td>
                                @endforeach
                                <td class="total">{{ $format($row['total'], $row['format']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach

    <p class="small text-muted mb-0">
        <i class="icon-base ti tabler-info-circle me-1"></i>
        الطلاب موزعين حسب فرقتهم وتخصصهم وحالة قيدهم الحالية. "المسجلين" = تسجيل قيد الاعتماد أو معتمد، و"المسددين" = تسجيل معتمد (تم خصم رسومه من المحفظة). أرصدة المحافظ هي الرصيد الحالي.
    </p>
</div>
