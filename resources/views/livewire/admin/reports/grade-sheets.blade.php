<div>
    <style>
        .grade-sheet .sheet-table th, .grade-sheet .sheet-table td { vertical-align: middle; padding: .45rem .7rem; text-align: center; }
        .grade-sheet .sheet-table thead th { background: rgba(var(--bs-primary-rgb), .06); color: var(--bs-heading-color); font-weight: 600; font-size: .8125rem; }
        .grade-sheet .sheet-table td.text-start, .grade-sheet .sheet-table th.text-start { text-align: start; }
        .grade-sheet .term-title { background: rgba(var(--bs-info-rgb), .1); color: var(--bs-heading-color); font-weight: 600; }
        .grade-sheet .term-footer td { background: rgba(var(--bs-primary-rgb), .05); font-weight: 600; }
        .grade-sheet .info-label { color: var(--bs-secondary-color); font-size: .8125rem; }
        .grade-sheet .signatures td { height: 70px; vertical-align: bottom; }
        .grade-sheet-print-title { display: none; }
        @media print {
            #layout-menu, #layout-navbar, .layout-footer, .no-print { display: none !important; }
            .grade-sheet { break-after: page; box-shadow: none !important; border: 0 !important; }
            .grade-sheet:last-of-type { break-after: auto; }
            .grade-sheet-print-title { display: block; text-align: center; margin-bottom: 8px; }
            .grade-sheet .sheet-table { font-size: 10px; }
            .grade-sheet .sheet-table th, .grade-sheet .sheet-table td { padding: 2px 4px; border: 1px solid #777 !important; color: #000 !important; background: #fff !important; }
            .grade-sheet .card-body { padding: 0 !important; }
        }
    </style>

    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3 no-print">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb breadcrumb-style1 mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('reports.index') }}">التقارير</a></li>
                    <li class="breadcrumb-item active">كشوف الدرجات</li>
                </ol>
            </nav>
            <h4 class="mb-1 fw-bold text-heading">كشوف الدرجات</h4>
            <p class="mb-0 text-muted small">بيان نتيجة العام لكل طالب: مواد كل ترم بالدرجات والتقديرات والمعدل الفصلي والتراكمي، جاهز للطباعة (كل طالب في صفحة).</p>
        </div>
        @if ($canPrint && $sheets->isNotEmpty())
            <button type="button" class="btn btn-label-secondary" onclick="window.print()">
                <i class="icon-base ti tabler-printer me-1"></i> طباعة الصفحة الحالية ({{ $sheets->count() }} كشف)
            </button>
        @endif
    </div>

    <div class="card mb-4 no-print">
        <div class="card-body py-3">
            <div class="row g-3 align-items-end">
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label small text-muted mb-1" for="sheet-year">السنة الدراسية</label>
                    <select id="sheet-year" class="form-select" wire:model.live="yearId">
                        @foreach ($years as $yearOption)
                            <option value="{{ $yearOption->id }}">{{ $yearOption->year }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label small text-muted mb-1" for="sheet-semester">الترم</label>
                    <select id="sheet-semester" class="form-select" wire:model.live="semester">
                        <option value="">العام كله</option>
                        @foreach (\App\Enums\Semester::cases() as $semesterCase)
                            <option value="{{ $semesterCase->value }}">{{ $semesterCase->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label small text-muted mb-1" for="sheet-level">الفرقة</label>
                    <select id="sheet-level" class="form-select" wire:model.live="levelId">
                        <option value="">اختر الفرقة</option>
                        @foreach ($levels as $level)
                            <option value="{{ $level->id }}">{{ $level->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label small text-muted mb-1" for="sheet-specialization">التخصص</label>
                    <select id="sheet-specialization" class="form-select" wire:model.live="specializationId">
                        <option value="">كل التخصصات</option>
                        @foreach ($specializations as $specialization)
                            <option value="{{ $specialization->id }}">{{ $specialization->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-12 col-lg-3">
                    <label class="form-label small text-muted mb-1" for="sheet-search">طالب معين (كود / اسم / رقم جلوس)</label>
                    <input id="sheet-search" type="text" class="form-control" placeholder="اتركه فارغاً لكل الطلاب" wire:model.live.debounce.400ms="search">
                </div>
                <div class="col-auto">
                    <span wire:loading class="spinner-border spinner-border-sm text-primary" role="status"></span>
                </div>
            </div>
        </div>
    </div>

    @if (! $levelId)
        <div class="card">
            <div class="card-body text-center py-5">
                <div class="avatar avatar-lg mx-auto mb-3"><span class="avatar-initial rounded-circle bg-label-primary"><i class="icon-base ti tabler-filter icon-32px"></i></span></div>
                <h6 class="mb-1">اختر الفرقة لعرض كشوف الدرجات</h6>
            </div>
        </div>
    @elseif ($sheets->isEmpty())
        <div class="card"><div class="card-body text-center text-muted py-5">لا يوجد طلاب مسجلين في هذا العام بالفلاتر المختارة.</div></div>
    @else
        @foreach ($sheets as $sheet)
            @php $student = $sheet['student']; @endphp
            <div class="card mb-4 grade-sheet" wire:key="sheet-{{ $student->id }}">
                <div class="card-body">
                    <div class="grade-sheet-print-title">
                        <h6 class="mb-0">نتيجة امتحانات {{ $student->level?->name }} - {{ $student->department?->specialization?->name }} - للعام الدراسي {{ $year->year }}</h6>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6 col-md-3"><div class="info-label">اسم الطالب</div><div class="fw-semibold text-heading">{{ $student->name }}</div></div>
                        <div class="col-6 col-md-2"><div class="info-label">كود الطالب</div><div class="fw-semibold">{{ $student->username }}</div></div>
                        <div class="col-6 col-md-2"><div class="info-label">رقم الجلوس</div><div class="fw-semibold">{{ $student->seat_number ?: '—' }}</div></div>
                        <div class="col-6 col-md-2"><div class="info-label">الفرقة / التخصص</div><div class="fw-semibold">{{ $student->level?->name }} · {{ $student->department?->specialization?->name }}</div></div>
                        <div class="col-6 col-md-3"><div class="info-label">التربية العسكرية</div><div class="fw-semibold">{{ $student->military_education_passed ? 'مجتاز' : 'غير مجتاز' }}</div></div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-3 sheet-table">
                            <thead>
                                <tr>
                                    <th>كود المقرر</th>
                                    <th class="text-start">اسم المقرر</th>
                                    <th>الساعات</th>
                                    <th>أعمال السنة</th>
                                    <th>التحريري</th>
                                    <th>المجموع</th>
                                    <th>التقدير</th>
                                    <th>النقاط</th>
                                    <th class="text-start">ملاحظة</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($sheet['terms'] as $term)
                                    <tr class="term-title"><td colspan="9" class="text-start">{{ $term['label'] }}</td></tr>
                                    @foreach ($term['courses'] as $registrationCourse)
                                        @php
                                            $hours = (int) $registrationCourse->course?->hours;
                                            $points = $registrationCourse->grade?->countsInGpa() ? $hours * (float) $registrationCourse->grade->points : null;
                                        @endphp
                                        <tr>
                                            <td>{{ $registrationCourse->course?->code }}</td>
                                            <td class="text-start">{{ $registrationCourse->course?->name }}</td>
                                            <td>{{ $hours }}</td>
                                            <td>{{ $registrationCourse->coursework_score !== null ? (float) $registrationCourse->coursework_score : '—' }}</td>
                                            <td>{{ $registrationCourse->written_score !== null ? (float) $registrationCourse->written_score : '—' }}</td>
                                            <td class="fw-semibold">{{ $registrationCourse->total_score !== null ? (float) $registrationCourse->total_score : '—' }}</td>
                                            <td class="fw-semibold">{{ $registrationCourse->grade?->name ?? '—' }}</td>
                                            <td>{{ $points !== null ? number_format($points, 1) : '—' }}</td>
                                            <td class="text-start small">{{ $registrationCourse->result_note }}</td>
                                        </tr>
                                    @endforeach
                                    <tr class="term-footer">
                                        <td colspan="3" class="text-start">المعدل الفصلي: {{ number_format($term['gpa']['gpa'], 2) }}</td>
                                        <td colspan="3">ساعات الترم: {{ $term['gpa']['total_hours'] }} · المكتسبة: {{ $term['gpa']['earned_hours'] }}</td>
                                        <td colspan="3">المعدل التراكمي بعد الترم: {{ number_format($term['cumulative']['gpa'], 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex flex-wrap gap-4 mb-3">
                        <div><span class="info-label">المعدل التراكمي:</span> <span class="fw-bold text-primary">{{ number_format($sheet['cumulative']['gpa'], 2) }}</span></div>
                        <div><span class="info-label">إجمالي الساعات المكتسبة:</span> <span class="fw-bold">{{ $sheet['cumulative']['earned_hours'] }}</span></div>
                        <div><span class="info-label">ساعات العام:</span> <span class="fw-bold">{{ $sheet['year_hours'] }}</span> <span class="info-label">(المكتسبة {{ $sheet['year_earned_hours'] }})</span></div>
                    </div>

                    <table class="table table-bordered table-sm mb-0 sheet-table signatures">
                        <thead>
                            <tr><th>كتبه</th><th>أملاه</th><th>راجعه</th><th>رئيس الكنترول</th><th>عميد المعهد</th></tr>
                        </thead>
                        <tbody><tr><td></td><td></td><td></td><td></td><td></td></tr></tbody>
                    </table>
                </div>
            </div>
        @endforeach

        <div class="no-print">{{ $students->links() }}</div>
    @endif
</div>
