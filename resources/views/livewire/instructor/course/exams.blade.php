<div>
    @include('livewire.instructor.partials.course-header')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <p class="text-muted mb-0">{{ $exams->count() }} امتحان</p>
        @if($isCurrentTerm)
            <a href="{{ route('instructor.exams.create', [$course, 'term' => $term->key()]) }}" class="btn btn-primary btn-icon-text"><i class="ti tabler-plus"></i> امتحان جديد</a>
        @endif
    </div>

    <div class="pf-card">
        @if($exams->isEmpty())
            <div class="pf-empty">
                <div class="pf-empty__icon"><i class="ti tabler-checklist"></i></div>
                <h3>لا توجد امتحانات</h3>
                <p>أنشئ امتحانًا يسحب أسئلته عشوائيًا من بنك الأسئلة لكل طالب، مع مدة محددة ونتيجة فورية أو مؤجلة.</p>
            </div>
        @else
            <ul class="pf-list">
                @foreach($exams as $exam)
                    <li class="pf-list__item" wire:key="instructor-exam-{{ $exam->id }}">
                        <span class="pf-list__icon pf-list__icon--gold"><i class="ti tabler-checklist"></i></span>
                        <div class="pf-list__main">
                            <p class="pf-list__title">
                                {{ $exam->title }}
                                @if(! $exam->isPublished())
                                    <span class="badge bg-label-secondary ms-1">مسودة</span>
                                @elseif($exam->isOpen())
                                    <span class="badge bg-label-danger ms-1">جاري الآن</span>
                                @elseif($exam->isUpcoming())
                                    <span class="badge bg-label-warning ms-1">قادم</span>
                                @else
                                    <span class="badge bg-label-success ms-1">انتهى</span>
                                @endif
                            </p>
                            <p class="pf-list__sub">
                                <span><i class="ti tabler-calendar"></i> {{ arDate($exam->starts_at, 'j F g:i A') }} ← {{ arDate($exam->ends_at, 'j F g:i A') }}</span>
                                <span><i class="ti tabler-help-circle"></i> {{ $exam->questions_count }} سؤال · {{ $exam->duration_minutes }} د</span>
                                <span><i class="ti tabler-users"></i> {{ $exam->submitted_count }} سلّم{{ $exam->attempts_count > $exam->submitted_count ? ' · '.($exam->attempts_count - $exam->submitted_count).' يحل الآن' : '' }}</span>
                                @if($exam->attempts_avg_score !== null)<span><i class="ti tabler-chart-bar"></i> المتوسط {{ formatMark($exam->attempts_avg_score) }} / {{ formatMark($exam->total_marks) }}</span>@endif
                            </p>
                        </div>
                        <div class="pf-list__actions flex-wrap">
                            <a href="{{ route('instructor.exams.results', $exam) }}" class="btn btn-sm btn-label-primary btn-icon-text"><i class="ti tabler-chart-bar"></i> النتائج</a>
                            @if($isCurrentTerm)
                                <a href="{{ route('instructor.exams.edit', $exam) }}" class="btn btn-sm btn-icon btn-label-secondary" title="تعديل"><i class="ti tabler-edit"></i></a>
                                <button type="button" class="btn btn-sm btn-icon {{ $exam->isPublished() ? 'btn-label-success' : 'btn-label-warning' }}" wire:click="togglePublish({{ $exam->id }})" wire:loading.attr="disabled" title="{{ $exam->isPublished() ? 'إلغاء النشر' : 'نشر' }}">
                                    <i class="ti {{ $exam->isPublished() ? 'tabler-world' : 'tabler-world-off' }}"></i>
                                </button>
                                @if($exam->attempts_count === 0)
                                    <button type="button" class="btn btn-sm btn-icon btn-label-danger" title="حذف" onclick="confirmAction('حذف الامتحان', 'سيتم حذف الامتحان نهائيًا.', () => @this.call('delete', {{ $exam->id }}))"><i class="ti tabler-trash"></i></button>
                                @endif
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
