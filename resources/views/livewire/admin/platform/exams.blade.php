<div>
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="mb-0 fw-bold text-heading">امتحانات المنصة</h4>
            <p class="mb-0 text-muted small">متابعة امتحانات الدكاترة ونتائجها، وإعادة فتح الامتحان لطالب عند وجود عذر.</p>
        </div>
        <div class="d-flex gap-2">
            <input type="text" class="form-control" wire:model.live.debounce.300ms="search" placeholder="بحث بالامتحان أو المادة">
            <select wire:model.live="termKey" class="form-select w-auto">
                @foreach($terms as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
            </select>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr><th>الامتحان</th><th>المادة</th><th>الدكتور</th><th class="text-center">الموعد</th><th class="text-center">سلّموا</th><th class="text-center">المتوسط</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse($exams as $exam)
                        <tr wire:key="admin-exam-{{ $exam->id }}">
                            <td>
                                <span class="fw-medium">{{ $exam->title }}</span>
                                @if(! $exam->isPublished())<span class="badge bg-label-secondary">مسودة</span>@elseif($exam->isOpen())<span class="badge bg-label-danger">جاري</span>@elseif($exam->isUpcoming())<span class="badge bg-label-warning">قادم</span>@else<span class="badge bg-label-success">انتهى</span>@endif
                                <div class="small text-muted">{{ $exam->questions_count }} سؤال · {{ $exam->duration_minutes }} دقيقة</div>
                            </td>
                            <td><span class="badge bg-label-primary">{{ $exam->course?->code }}</span> {{ $exam->course?->name }}</td>
                            <td class="small">{{ $exam->instructor?->displayName() ?? '—' }}</td>
                            <td class="text-center small text-nowrap">{{ $exam->starts_at->format('Y-m-d H:i') }}<br><span class="text-muted">{{ $exam->ends_at->format('Y-m-d H:i') }}</span></td>
                            <td class="text-center">{{ $exam->submitted_count }}</td>
                            <td class="text-center">{{ $exam->attempts_avg_score !== null ? formatMark($exam->attempts_avg_score).' / '.formatMark($exam->total_marks) : '—' }}</td>
                            <td class="text-end"><a href="{{ route('platform.exams.results', $exam) }}" class="btn btn-sm btn-label-primary">النتائج</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">لا توجد امتحانات في هذا الترم</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
