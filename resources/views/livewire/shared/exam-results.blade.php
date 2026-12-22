<div @if($exam->isOpen()) wire:poll.30s @endif>
    <a href="{{ $backUrl }}" class="pf-back"><i class="ti tabler-arrow-right"></i> {{ $backLabel }}</a>

    <div class="pf-page-head">
        <div>
            <h1 class="pf-title">{{ $exam->title }}</h1>
            <p>{{ $exam->course?->name }} · {{ arDate($exam->starts_at, 'j F g:i A') }} ← {{ arDate($exam->ends_at, 'j F g:i A') }}
                @if($exam->isOpen())<span class="badge bg-label-danger ms-1">جاري الآن · يتحدث تلقائيًا</span>@endif
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if($exam->resultsVisible())
                <span class="badge bg-label-success align-self-center px-3 py-2"><i class="ti tabler-eye"></i> النتيجة ظاهرة للطلاب</span>
                @if($exam->result_visibility === \App\Enums\ExamResultVisibility::MANUAL)
                    <button class="btn btn-label-secondary" wire:click="hideResults" wire:loading.attr="disabled">إخفاء النتيجة</button>
                @endif
            @else
                <button class="btn btn-gold btn-icon-text" onclick="confirmAction('إعلان النتيجة', 'ستظهر الدرجات لكل الطلاب الذين سلّموا. متابعة؟', () => @this.call('releaseResults'), false, 'إعلان')"><i class="ti tabler-speakerphone"></i> إعلان النتيجة الآن</button>
            @endif
            <a href="{{ $exportUrl }}" class="btn btn-label-primary btn-icon-text"><i class="ti tabler-file-spreadsheet"></i> تصدير Excel</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        @php
            $cards = [
                ['label' => 'الطلاب المسجلين', 'value' => $summary['registered'], 'icon' => 'tabler-users'],
                ['label' => 'سلّموا', 'value' => $summary['submitted'].($summary['in_progress'] ? ' (+'.$summary['in_progress'].' يحل)' : ''), 'icon' => 'tabler-send'],
                ['label' => 'المتوسط', 'value' => $summary['average'] !== null ? formatMark($summary['average']).' / '.formatMark($exam->total_marks) : '—', 'icon' => 'tabler-chart-bar'],
                ['label' => 'أعلى / أقل', 'value' => $summary['highest'] !== null ? formatMark($summary['highest']).' / '.formatMark($summary['lowest']) : '—', 'icon' => 'tabler-arrows-vertical'],
                ['label' => 'نسبة النجاح (≥50%)', 'value' => $summary['pass_rate'] !== null ? $summary['pass_rate'].'%' : '—', 'icon' => 'tabler-trophy'],
            ];
        @endphp
        @foreach($cards as $card)
            <div class="col-6 col-md">
                <div class="pf-card pf-card__body py-3 h-100">
                    <small class="text-muted d-flex align-items-center gap-1"><i class="ti {{ $card['icon'] }}"></i> {{ $card['label'] }}</small>
                    <strong class="fs-5">{{ $card['value'] }}</strong>
                </div>
            </div>
        @endforeach
    </div>

    <div class="pf-tabs">
        <button type="button" class="pf-tab {{ $view === 'attempts' ? 'active' : '' }}" wire:click="$set('view', 'attempts')"><i class="ti tabler-list"></i> المحاولات</button>
        <button type="button" class="pf-tab {{ $view === 'analysis' ? 'active' : '' }}" wire:click="$set('view', 'analysis')"><i class="ti tabler-chart-dots"></i> تحليل الأسئلة</button>
        <button type="button" class="pf-tab {{ $view === 'absent' ? 'active' : '' }}" wire:click="$set('view', 'absent')"><i class="ti tabler-user-off"></i> لم يدخلوا ({{ max($summary['registered'] - $summary['started'], 0) }})</button>
    </div>

    @if($view === 'attempts')
        <div class="pf-card">
            <div class="pf-card__head">
                <input type="search" class="form-control" style="max-width: 20rem" placeholder="بحث باسم أو كود الطالب..." wire:model.live.debounce.300ms="search">
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>الطالب</th>
                            <th class="text-center">الحالة</th>
                            <th class="text-center">الدرجة</th>
                            <th class="text-center">البداية</th>
                            <th class="text-center">التسليم</th>
                            <th class="text-center d-none d-md-table-cell">المدة</th>
                            <th class="text-center d-none d-md-table-cell" title="مرات مغادرة صفحة الامتحان / تغيير الجهاز">تنبيهات</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($attempts as $attempt)
                            <tr wire:key="attempt-row-{{ $attempt->id }}">
                                <td>
                                    <div class="fw-semibold">{{ $attempt->student?->name ?? 'طالب محذوف' }}</div>
                                    <small class="text-muted" dir="ltr">{{ $attempt->student?->username }}</small>
                                    @if($attempt->student?->section_number)<small class="text-muted"> · سكشن {{ $attempt->student->section_number }}</small>@endif
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $attempt->isFinished() ? (match ($attempt->status) { \App\Enums\ExamAttemptStatus::EXPIRED => 'bg-label-warning', \App\Enums\ExamAttemptStatus::TERMINATED => 'bg-label-danger', default => 'bg-label-success' }) : 'bg-label-danger' }}">{{ $attempt->status->label() }}</span>
                                    @if($exam->max_attempts > 1)
                                        <div class="small text-muted mt-1">محاولة {{ $attempt->attempt_number }}@if($countedIds->contains($attempt->id) && $attempt->isFinished()) · <span class="text-success fw-semibold">المُحتسبة</span>@endif</div>
                                    @endif
                                </td>
                                <td class="text-center fw-bold">{{ $attempt->isFinished() ? formatMark($attempt->score).' / '.formatMark($exam->total_marks) : '—' }}</td>
                                <td class="text-center small text-nowrap">
                                    <div>{{ arDate($attempt->started_at, 'j F Y') }}</div>
                                    <div class="text-muted">{{ arDate($attempt->started_at, 'g:i:s A') }}</div>
                                </td>
                                <td class="text-center small text-nowrap">
                                    @if($attempt->submitted_at)
                                        <div>{{ arDate($attempt->submitted_at, 'j F Y') }}</div>
                                        <div class="text-muted">{{ arDate($attempt->submitted_at, 'g:i:s A') }}</div>
                                    @else
                                        <span class="text-muted">لم يُسلّم بعد</span>
                                    @endif
                                </td>
                                <td class="text-center d-none d-md-table-cell small">{{ $attempt->durationInMinutes() !== null ? $attempt->durationInMinutes().' د' : 'متبقي '.ceil($attempt->remainingSeconds() / 60).' د' }}</td>
                                <td class="text-center d-none d-md-table-cell">
                                    @if($attempt->focus_lost_count > 0)<span class="badge bg-label-warning" title="مخالفات (خروج من الامتحان / لقطة شاشة)"><i class="ti tabler-eye-off"></i> {{ $attempt->focus_lost_count }}</span>@endif
                                    @if($attempt->device_switches > 0)<span class="badge bg-label-danger" title="فتح الامتحان من جهاز آخر"><i class="ti tabler-devices"></i> {{ $attempt->device_switches }}</span>@endif
                                    @if($attempt->focus_lost_count === 0 && $attempt->device_switches === 0)<span class="text-muted">—</span>@endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @if($attempt->isFinished())
                                        <a href="{{ route($attemptRoute, $attempt) }}" class="btn btn-sm btn-icon btn-label-primary" title="عرض الإجابات"><i class="ti tabler-eye"></i></a>
                                    @endif
                                    @if($canReset)
                                        <button type="button" class="btn btn-sm btn-icon btn-label-danger" title="السماح بإعادة الامتحان"
                                                onclick="confirmAction('إعادة فتح الامتحان للطالب', {{ \Illuminate\Support\Js::from('سيتم حذف محاولة '.($attempt->student?->name ?? '').($exam->max_attempts > 1 ? ' رقم '.$attempt->attempt_number : '').' ودرجتها، وتُرد له المحاولة ليدخل مرة أخرى بأسئلة جديدة.') }}, () => @this.call('resetAttempt', {{ $attempt->id }}))"><i class="ti tabler-rotate"></i></button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-5">لم يبدأ أي طالب الامتحان بعد</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @elseif($view === 'analysis')
        <div class="pf-card">
            <div class="pf-card__head"><h2><i class="ti tabler-chart-dots"></i> الأسئلة مرتبة من الأصعب للأسهل</h2></div>
            @if($analysis->isEmpty())
                <p class="text-center text-muted py-5 mb-0">لا توجد محاولات مسلّمة بعد</p>
            @else
                <ul class="pf-list">
                    @foreach($analysis as $row)
                        <li class="pf-list__item">
                            <div class="pf-list__main">
                                <p class="pf-list__title">{{ \Illuminate\Support\Str::limit($row['body'], 180) }}</p>
                                <p class="pf-list__sub"><span>ظهر لـ {{ $row['shown'] }} طالب</span><span>أجاب {{ $row['answered'] }}</span><span>صحيح {{ $row['correct'] }}</span></p>
                                <div class="progress mt-2" style="height: 6px; max-width: 24rem">
                                    <div class="progress-bar {{ $row['rate'] < 40 ? 'bg-danger' : ($row['rate'] < 70 ? 'bg-warning' : 'bg-success') }}" style="width: {{ $row['rate'] }}%"></div>
                                </div>
                            </div>
                            <span class="pf-chip {{ $row['rate'] < 40 ? 'pf-chip--danger' : ($row['rate'] < 70 ? 'pf-chip--gold' : 'pf-chip--success') }}">{{ $row['rate'] }}%</span>
                        </li>
                    @endforeach
                </ul>
                <p class="small text-muted px-3 py-2 mb-0 border-top"><i class="ti tabler-bulb"></i> سؤال بنسبة صحيحة منخفضة جدًا قد يكون صعبًا أو إجابته الصحيحة محددة بشكل خاطئ في البنك.</p>
            @endif
        </div>
    @else
        <div class="pf-card">
            @if($absentees->isEmpty())
                <p class="text-center text-muted py-5 mb-0">كل الطلاب المسجلين دخلوا الامتحان 👏</p>
            @else
                <ul class="pf-list">
                    @foreach($absentees as $student)
                        <li class="pf-list__item py-2">
                            <span class="pf-avatar" style="width: 2rem; height: 2rem; font-size: .85rem">{{ mb_substr($student->name, 0, 1) }}</span>
                            <div class="pf-list__main"><p class="pf-list__title">{{ $student->name }}</p></div>
                            <small class="text-muted" dir="ltr">{{ $student->username }}</small>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif
</div>
