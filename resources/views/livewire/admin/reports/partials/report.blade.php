@once
    <style>
        .report-table th, .report-table td { white-space: nowrap; vertical-align: middle; padding: .6rem .85rem; }
        .report-table thead th { background: rgba(var(--bs-primary-rgb), .06); color: var(--bs-heading-color); font-weight: 600; font-size: .8125rem; position: sticky; top: 0; z-index: 1; }
        .report-table td.is-number, .report-table th.is-number { text-align: center; }
        .report-table td.is-check { text-align: center; color: var(--bs-success); font-weight: 700; }
        .report-table td.is-empty { color: var(--bs-secondary-color); opacity: .5; text-align: center; }
        .report-table td.serial { color: var(--bs-secondary-color); text-align: center; width: 1%; }
        .report-table-wrapper { max-height: 70vh; }
        .report-print-header { display: none; }
        @media print {
            #layout-menu, #layout-navbar, .layout-footer, .no-print { display: none !important; }
            .card { box-shadow: none !important; border: 0 !important; }
            .report-print-header { display: block; text-align: center; margin-bottom: 12px; }
            .report-table-wrapper { max-height: none !important; overflow: visible !important; }
            .report-table { font-size: 10px; }
            .report-table th, .report-table td { padding: 3px 5px; border: 1px solid #999 !important; color: #000 !important; background: #fff !important; }
        }
    </style>
@endonce

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3 no-print">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb breadcrumb-style1 mb-1 small">
                <li class="breadcrumb-item"><a href="{{ route('reports.index') }}">التقارير</a></li>
                <li class="breadcrumb-item active">{{ $reportTitle }}</li>
            </ol>
        </nav>
        <h4 class="mb-1 fw-bold text-heading">{{ $reportTitle }}</h4>
        @if ($reportDescription)
            <p class="mb-0 text-muted small">{{ $reportDescription }}</p>
        @endif
    </div>
    @if ($canExport && $missing === [] && $rows !== [])
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-label-success" wire:click="exportCsv">
                <i class="icon-base ti tabler-file-spreadsheet me-1"></i> تصدير Excel
            </button>
            <button type="button" class="btn btn-label-secondary" onclick="window.print()">
                <i class="icon-base ti tabler-printer me-1"></i> طباعة
            </button>
        </div>
    @endif
</div>

<div class="report-print-header">
    <h5 class="mb-1">{{ $reportTitle }}</h5>
    <div class="small">{{ $this->filterSummary() }}</div>
</div>

@if ($filters !== [] || $extraFilters !== [])
    <div class="card mb-4 no-print">
        <div class="card-body py-3">
            <div class="row g-3 align-items-end">
                @if (in_array('year', $filters, true))
                    <div class="col-sm-6 col-lg-2">
                        <label class="form-label small text-muted mb-1" for="report-year">السنة الدراسية</label>
                        <select id="report-year" class="form-select" wire:model.live="yearId">
                            @foreach ($years as $year)
                                <option value="{{ $year->id }}">{{ $year->year }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @if (in_array('semester', $filters, true))
                    <div class="col-sm-6 col-lg-2">
                        <label class="form-label small text-muted mb-1" for="report-semester">الترم</label>
                        <select id="report-semester" class="form-select" wire:model.live="semester">
                            @foreach (\App\Enums\Semester::cases() as $semesterCase)
                                <option value="{{ $semesterCase->value }}">{{ $semesterCase->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @if (in_array('dates', $filters, true))
                    <div class="col-sm-6 col-lg-2">
                        <label class="form-label small text-muted mb-1" for="report-from">من</label>
                        <input id="report-from" type="date" class="form-control" wire:model.live="fromDate">
                    </div>
                    <div class="col-sm-6 col-lg-2">
                        <label class="form-label small text-muted mb-1" for="report-to">إلى</label>
                        <input id="report-to" type="date" class="form-control" wire:model.live="toDate">
                    </div>
                @endif
                @if (in_array('level', $filters, true))
                    <div class="col-sm-6 col-lg-2">
                        <label class="form-label small text-muted mb-1" for="report-level">الفرقة</label>
                        <select id="report-level" class="form-select" wire:model.live="levelId">
                            <option value="">{{ in_array('level', $this->requiredFilters(), true) ? 'اختر الفرقة' : 'كل الفرق' }}</option>
                            @foreach ($levels as $level)
                                <option value="{{ $level->id }}">{{ $level->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @if (in_array('specialization', $filters, true))
                    <div class="col-sm-6 col-lg-2">
                        <label class="form-label small text-muted mb-1" for="report-specialization">التخصص</label>
                        <select id="report-specialization" class="form-select" wire:model.live="specializationId">
                            <option value="">كل التخصصات</option>
                            @foreach ($specializations as $specialization)
                                <option value="{{ $specialization->id }}">{{ $specialization->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @foreach ($extraFilters as $property => $filter)
                    <div class="col-sm-6 col-lg-2" wire:key="extra-{{ $property }}">
                        <label class="form-label small text-muted mb-1" for="report-{{ $property }}">{{ $filter['label'] }}</label>
                        <select id="report-{{ $property }}" class="form-select" wire:model.live="{{ $property }}">
                            @foreach ($filter['options'] as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <div class="col-auto">
                    <span wire:loading class="spinner-border spinner-border-sm text-primary" role="status"></span>
                </div>
            </div>
        </div>
    </div>
@endif

@if ($missing !== [])
    <div class="card">
        <div class="card-body text-center py-5">
            <div class="avatar avatar-lg mx-auto mb-3"><span class="avatar-initial rounded-circle bg-label-primary"><i class="icon-base ti tabler-filter icon-32px"></i></span></div>
            <h6 class="mb-1">اختر {{ implode(' و', $missing) }} لعرض التقرير</h6>
            <p class="text-muted small mb-0">التقرير بيتعرض بعد اختيار الفلاتر المطلوبة.</p>
        </div>
    </div>
@else
    @if ($summary !== [])
        <div class="d-flex flex-wrap gap-3 mb-3 no-print">
            @foreach ($summary as $label => $value)
                <div class="card shadow-none border px-3 py-2" wire:key="summary-{{ $loop->index }}">
                    <span class="small text-muted">{{ $label }}</span>
                    <span class="fw-bold text-heading">{{ $value }}</span>
                </div>
            @endforeach
        </div>
    @endif

    <div class="card">
        @if ($rows === [])
            <div class="card-body text-center text-muted py-5">
                <i class="icon-base ti tabler-database-off icon-32px d-block mb-2 opacity-50"></i>
                لا توجد بيانات مطابقة للفلاتر المختارة.
            </div>
        @else
            <div class="table-responsive report-table-wrapper">
                <table class="table table-hover table-sm mb-0 report-table">
                    <thead>
                        <tr>
                            <th class="is-number">م</th>
                            @foreach ($columns as $key => $heading)
                                <th @class(['is-number' => str_starts_with($key, 'n_') || str_starts_with($key, 'c_')])>{{ $heading }}</th>
                            @endforeach
                            @if ($this->hasRowAction())
                                <th class="no-print"></th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $index => $row)
                            <tr wire:key="report-row-{{ $row['_id'] ?? $index }}">
                                <td class="serial">{{ $index + 1 }}</td>
                                @foreach ($columns as $key => $heading)
                                    @php $value = $row[$key] ?? ''; @endphp
                                    <td @class([
                                        'is-check' => str_starts_with($key, 'c_') && $value !== '',
                                        'is-empty' => $value === '' || $value === null,
                                        'is-number' => str_starts_with($key, 'n_'),
                                    ])>{{ $value === '' || $value === null ? '—' : $value }}</td>
                                @endforeach
                                @if ($this->hasRowAction())
                                    <td class="no-print text-end">
                                        <button type="button" class="btn btn-sm btn-icon btn-text-primary" wire:click="editRow({{ $row['_id'] }})" title="تعديل">
                                            <i class="icon-base ti tabler-edit"></i>
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-footer small text-muted no-print">عدد السجلات: {{ number_format(count($rows)) }}</div>
        @endif
    </div>
@endif
