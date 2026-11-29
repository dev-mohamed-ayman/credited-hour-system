<div>
    @php
        $hour = (int) now()->format('G');
        $greeting = $hour < 12 ? 'صباح الخير' : 'مساء الخير';
        $hoursProgress = $requiredHours > 0 ? min(round($stats['earned_hours'] / $requiredHours * 100), 100) : 0;
        $nextLecture = $todayLectures->first(fn ($lecture) => $lecture->end_time > now()->format('H:i:s'));
    @endphp

    {{-- Hero --}}
    <section class="pf-hero mb-4">
        <div class="row g-4 align-items-center position-relative" style="z-index: 1">
            <div class="col-lg-6">
                <p class="mb-1">{{ $greeting }} 👋</p>
                <h1>{{ $student->name }}</h1>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <span class="pf-chip" dir="ltr"><i class="ti tabler-id"></i> {{ $student->username }}</span>
                    @if($student->level)<span class="pf-chip"><i class="ti tabler-stairs"></i> {{ $student->level->name }}</span>@endif
                    @if($student->section)<span class="pf-chip"><i class="ti tabler-users-group"></i> {{ $student->section->name }}</span>@endif
                    @if($term)<span class="pf-chip"><i class="ti tabler-calendar"></i> {{ $term->label() }}</span>@endif
                </div>
            </div>
            <div class="col-lg-6">
                <div class="pf-hero__stats">
                    <div class="pf-hero__stat">
                        <span>المعدل التراكمي</span>
                        <strong>{{ $stats['cgpa'] }}</strong>
                        <small class="d-block" style="color: rgba(255,255,255,.65)">من 4.0</small>
                    </div>
                    <div class="pf-hero__stat">
                        <span>الساعات المجتازة</span>
                        <strong>{{ $stats['earned_hours'] }}</strong>
                        <small class="d-block" style="color: rgba(255,255,255,.65)">من {{ $requiredHours }}</small>
                    </div>
                    <div class="pf-hero__stat">
                        <span>مواد الترم</span>
                        <strong>{{ $currentRegistration?->courses->count() ?? 0 }}</strong>
                        <small class="d-block" style="color: rgba(255,255,255,.65)">{{ $currentRegistration?->status->label() ?? 'غير مسجل' }}</small>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Alerts --}}
    @if ($student->isPortalReadOnly())
        <div class="alert alert-warning d-flex align-items-center gap-3 mb-4" role="alert">
            <i class="ti tabler-lock fs-2"></i>
            <div>
                <h5 class="mb-1 alert-heading">الحساب للعرض فقط — {{ $student->status->label() }}</h5>
                <span>يمكنك الاطلاع على بياناتك وبيان الحالة فقط، ولا يمكنك إجراء أي عمليات على الحساب.</span>
            </div>
        </div>
    @endif

    @if ($hasUnpaidFees && ! $student->isPortalReadOnly())
        <div class="alert alert-danger d-flex gap-3 mb-4" role="alert">
            <i class="ti tabler-alert-circle fs-2"></i>
            <div>
                <h5 class="mb-1 alert-heading">تنبيه هام - تسجيل المواد موقوف</h5>
                <span>
                    يوجد لديك {{ $unpaidFeeTickets->count() }} حافظة رسوم غير مدفوعة بإجمالي
                    <strong>{{ number_format((float) $unpaidFeeTickets->sum('amount'), 2) }} ج.م</strong>.
                    لن تتمكن من تسجيل المواد قبل السداد، وسيُفتح التسجيل تلقائياً بعد تسجيل السداد لدى الشؤون المالية.
                </span>
                <ul class="mb-0 mt-2 small">
                    @foreach ($unpaidFeeTickets as $ticket)
                        <li>
                            {{ $ticket->fee_name ?? 'حافظة رسوم' }} — <strong>{{ number_format((float) $ticket->amount, 2) }} ج.م</strong>
                            <span class="text-muted">(رقم {{ $ticket->ticket_number }})</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    @if ($activeWarnings->isNotEmpty())
        <div class="pf-card mb-4 {{ $dangerCount > 0 ? 'border-danger' : 'border-warning' }}" x-data="{ open: false }">
            <div class="pf-card__head">
                <h2 class="{{ $warningColorClass }}"><i class="ti tabler-alert-triangle {{ $warningColorClass }}"></i> الإنذارات الأكاديمية ({{ $warningCount }})</h2>
                <div class="d-flex gap-1 flex-wrap">
                    @if ($dangerCount > 0)<span class="badge bg-label-danger">{{ $dangerCount }} إنذار خطر</span>@endif
                    @if ($warningOnlyCount > 0)<span class="badge bg-label-warning">{{ $warningOnlyCount }} إنذار تحذير</span>@endif
                </div>
            </div>
            <div class="pf-card__body">
                <div class="row g-2 mb-3">
                    @foreach ($activeWarnings as $warning)
                        <div class="col-md-6">
                            <div class="alert {{ $warning->type->value === 'danger' ? 'alert-danger' : 'alert-warning' }} mb-0 py-2">
                                <span class="fw-bold d-block">{{ $warning->type->label() }} أكاديمي</span>
                                <span>{{ $warning->reason }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
                <button type="button" class="btn btn-link p-0" @click="open = !open"><i class="ti tabler-info-circle"></i> كيف ألغي الإنذار؟</button>
                <div x-show="open" x-collapse class="alert alert-info mt-2 mb-0">
                    <p class="mb-1">على الطالب الذي وجه له إنذار اكاديمي أن يرفع <b>معدله التراكمي (CGPA)</b> إلى <b>({{ $warningThreshold }})</b> فما فوق لإلغاء مفعول الإنذار في مدة أقصاها فصلين دراسيين.</p>
                    <p class="mb-0">يفصل الطالب من التخصص إذا أخفق في رفع <b>معدله التراكمي (CGPA)</b> إلى <b>({{ $warningThreshold }})</b> بعد مرور مدة فصلين دراسيين متتاليين.</p>
                </div>
            </div>
        </div>
    @endif

    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            @if($platformEnabled)
                {{-- Today --}}
                <div class="pf-card mb-4">
                    <div class="pf-card__head">
                        <h2><i class="ti tabler-calendar-time"></i> محاضرات اليوم</h2>
                        <a href="{{ route('student.timetable') }}" class="pf-link small">الجدول كامل <i class="ti tabler-chevron-left"></i></a>
                    </div>
                    @if($todayLectures->isEmpty())
                        <div class="pf-card__body text-center text-muted py-4">
                            <i class="ti tabler-mood-smile fs-1 d-block mb-1"></i>
                            لا توجد محاضرات اليوم
                        </div>
                    @else
                        <ul class="pf-list">
                            @foreach($todayLectures as $lecture)
                                @php $finished = $lecture->end_time <= now()->format('H:i:s'); @endphp
                                <li class="pf-list__item {{ $finished ? 'opacity-50' : '' }}">
                                    <span class="pf-list__icon" style="background: color-mix(in srgb, {{ \App\Support\CourseColor::for($lecture->course?->code) }} 12%, #fff); color: {{ \App\Support\CourseColor::for($lecture->course?->code) }}"><i class="ti tabler-presentation"></i></span>
                                    <div class="pf-list__main">
                                        <p class="pf-list__title">{{ $lecture->course?->name }}</p>
                                        <p class="pf-list__sub"><span><i class="ti tabler-map-pin"></i> {{ $lecture->venue?->name ?? '—' }}</span></p>
                                    </div>
                                    <span class="pf-chip {{ $nextLecture?->is($lecture) ? 'pf-chip--gold' : 'pf-chip--muted' }}">
                                        {{ \App\Services\Platform\TimetableService::formatTime($lecture->start_time) }} – {{ \App\Services\Platform\TimetableService::formatTime($lecture->end_time) }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                {{-- Platform exams --}}
                @if($platformExams->isNotEmpty())
                    <div class="pf-card mb-4">
                        <div class="pf-card__head">
                            <h2><i class="ti tabler-checklist"></i> امتحانات المنصة</h2>
                            <a href="{{ route('student.exams.index') }}" class="pf-link small">كل الامتحانات <i class="ti tabler-chevron-left"></i></a>
                        </div>
                        <ul class="pf-list">
                            @foreach($platformExams as $exam)
                                <li class="pf-list__item">
                                    <span class="pf-list__icon pf-list__icon--gold"><i class="ti tabler-checklist"></i></span>
                                    <div class="pf-list__main">
                                        <p class="pf-list__title">{{ $exam->title }}</p>
                                        <p class="pf-list__sub"><span>{{ $exam->course?->name }}</span><span>{{ $exam->questions_count }} سؤال · {{ $exam->duration_minutes }} دقيقة</span></p>
                                        <div class="mt-1">@include('partials.platform.exam-status', ['exam' => $exam, 'attempt' => null])</div>
                                    </div>
                                    @if($exam->isOpen())
                                        <div class="pf-list__actions">
                                            <a href="{{ route('student.exams.take', $exam->id) }}" class="btn btn-gold btn-sm btn-icon-text"><i class="ti tabler-player-play"></i> ادخل</a>
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Recent materials --}}
                <div class="pf-card">
                    <div class="pf-card__head">
                        <h2><i class="ti tabler-files"></i> أحدث المحتوى</h2>
                        <a href="{{ route('student.courses.index') }}" class="pf-link small">موادي <i class="ti tabler-chevron-left"></i></a>
                    </div>
                    @if($recentMaterials->isEmpty())
                        <div class="pf-card__body text-center text-muted py-4">
                            <i class="ti tabler-folder-open fs-1 d-block mb-1"></i>
                            لا يوجد محتوى منشور لموادك بعد
                        </div>
                    @else
                        <ul class="pf-list">
                            @foreach($recentMaterials as $material)
                                <li class="pf-list__item">
                                    <span class="pf-list__icon pf-list__icon--pdf"><i class="ti tabler-file-type-pdf"></i></span>
                                    <div class="pf-list__main">
                                        <p class="pf-list__title">
                                            {{ $material->title }}
                                            @if($platform->isNew($material))<span class="pf-chip pf-chip--gold ms-1" style="font-size: .7rem">جديد</span>@endif
                                        </p>
                                        <p class="pf-list__sub"><span>{{ $material->course?->name }}</span><span>{{ arDiff($material->published_at ?? $material->created_at) }}</span></p>
                                    </div>
                                    <div class="pf-list__actions">
                                        <a href="{{ route('student.materials.show', $material->id) }}" class="btn btn-label-primary btn-sm btn-icon-text"><i class="ti tabler-eye"></i> عرض</a>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @else
                <div class="pf-card">
                    <div class="pf-card__head"><h2><i class="ti tabler-chart-line"></i> تقدمك الأكاديمي</h2></div>
                    <div class="pf-card__body">
                        @include('livewire.student.partials.academic-progress')
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-4">
            {{-- Registration status --}}
            <div class="pf-card mb-4">
                <div class="pf-card__head">
                    <h2><i class="ti tabler-clipboard-check"></i> تسجيل الترم الحالي</h2>
                </div>
                <div class="pf-card__body">
                    @if ($currentRegistration)
                        @php
                            $statusClass = match ($currentRegistration->status) {
                                \App\Enums\RegistrationStatus::APPROVED => 'success',
                                \App\Enums\RegistrationStatus::REJECTED, \App\Enums\RegistrationStatus::CANCELLED => 'danger',
                                default => 'warning',
                            };
                        @endphp
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="text-muted">الحالة</span>
                            <span class="badge bg-label-{{ $statusClass }} px-3 py-2">{{ $currentRegistration->status->label() }}</span>
                        </div>
                        @if ($currentRegistration->status === \App\Enums\RegistrationStatus::REJECTED && ! empty($currentRegistration->rejection_reason))
                            <div class="alert alert-danger py-2 small">سبب الرفض: {{ $currentRegistration->rejection_reason }}</div>
                        @endif
                        <div class="d-grid gap-2 small">
                            <div class="d-flex justify-content-between"><span><i class="ti tabler-user-check"></i> الإرشاد الأكاديمي</span><span class="{{ $currentRegistration->approvedByAdvisor ? 'text-success' : 'text-warning' }} fw-semibold">{{ $currentRegistration->approvedByAdvisor ? 'تمت الموافقة' : 'قيد الانتظار' }}</span></div>
                            <div class="d-flex justify-content-between"><span><i class="ti tabler-building-bank"></i> الشؤون المالية</span><span class="{{ $currentRegistration->approvedByUser ? 'text-success' : 'text-warning' }} fw-semibold">{{ $currentRegistration->approvedByUser ? 'تمت الموافقة' : 'قيد الانتظار' }}</span></div>
                            <div class="d-flex justify-content-between"><span><i class="ti tabler-book"></i> المواد / الساعات</span><span class="fw-semibold">{{ $currentRegistration->courses->count() }} مادة · {{ $currentRegistration->courses->sum(fn ($c) => $c->course?->hours ?? 0) }} ساعة</span></div>
                        </div>
                    @else
                        <div class="text-center py-2">
                            <i class="ti tabler-alert-triangle fs-1 text-warning d-block mb-1"></i>
                            <p class="fw-bold mb-1">لم تسجّل مواد هذا الترم بعد</p>
                            @unless($student->isPortalReadOnly())
                                <a href="{{ route('student.course-registrations.index') }}" class="btn btn-primary btn-sm mt-2">تسجيل المقررات</a>
                            @endunless
                        </div>
                    @endif
                </div>
            </div>

            {{-- Quick facts --}}
            <div class="pf-card mb-4">
                <ul class="pf-list">
                    @if ($examSeat)
                        <li class="pf-list__item">
                            <span class="pf-list__icon"><i class="ti tabler-id"></i></span>
                            <div class="pf-list__main"><p class="pf-list__sub mt-0">رقم الجلوس</p><p class="pf-list__title fs-5">{{ $examSeat->seat_number }}</p><p class="pf-list__sub">{{ $examSeat->committee->name }}</p></div>
                        </li>
                    @endif
                    <li class="pf-list__item">
                        <span class="pf-list__icon pf-list__icon--gold"><i class="ti tabler-wallet"></i></span>
                        <div class="pf-list__main"><p class="pf-list__sub mt-0">رصيد المحفظة</p><p class="pf-list__title fs-5">{{ number_format($walletBalance, 2) }} ج.م</p></div>
                    </li>
                    @if ($student->academicAdvisor)
                        <li class="pf-list__item">
                            <span class="pf-list__icon"><i class="ti tabler-user-star"></i></span>
                            <div class="pf-list__main">
                                <p class="pf-list__sub mt-0">المرشد الأكاديمي</p>
                                <p class="pf-list__title">{{ $student->academicAdvisor->name }}</p>
                                @if (! empty($student->academicAdvisor->email))<p class="pf-list__sub"><i class="ti tabler-mail"></i> {{ $student->academicAdvisor->email }}</p>@endif
                            </div>
                        </li>
                    @endif
                    @if (in_array($student->gender, ['male', 'ذكر'], true))
                        <li class="pf-list__item">
                            <span class="pf-list__icon"><i class="ti tabler-shield"></i></span>
                            <div class="pf-list__main">
                                <p class="pf-list__sub mt-0">التربية العسكرية</p>
                                @if ($student->hasPassedMilitaryEducation())
                                    <span class="badge bg-label-success"><i class="ti tabler-check"></i> تم الإنجاز بنجاح</span>
                                @else
                                    <span class="badge bg-label-warning"><i class="ti tabler-clock-hour-4"></i> قيد الإنجاز / غير مكتمل</span>
                                    @if ($lastMil = $student->lastMilitaryEducationEnrollment())
                                        <p class="pf-list__sub">آخر تسجيل: {{ $lastMil->militaryEducationCourse?->name ?? '—' }} @if (! empty($lastMil->status))({{ $lastMil->status->label() }})@endif</p>
                                    @endif
                                @endif
                            </div>
                        </li>
                    @endif
                </ul>
            </div>
        </div>
    </div>

    {{-- Current courses --}}
    @if($platformEnabled && $courseCards->isNotEmpty())
        <section class="mb-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h2 class="pf-section-title mb-0"><i class="ti tabler-books"></i> موادي هذا الترم</h2>
                <a href="{{ route('student.courses.index') }}" class="pf-link">عرض الكل <i class="ti tabler-chevron-left"></i></a>
            </div>
            <div class="pf-course-grid">
                @foreach($courseCards->take(4) as $card)
                    @php $course = $card['course']; @endphp
                    <a href="{{ route('student.courses.show', $course->id) }}" class="pf-course" style="--course-color: {{ \App\Support\CourseColor::for($course->code) }}">
                        @if($card['new_count'] > 0)<span class="pf-new-dot">{{ $card['new_count'] }} جديد</span>@endif
                        <div class="pf-course__band"><span class="pf-course__code">{{ $course->code }}</span><i class="ti tabler-book-2 fs-3 opacity-75"></i></div>
                        <div class="pf-course__body">
                            <h3 class="pf-course__name">{{ $course->name }}</h3>
                            <div class="pf-course__meta">
                                <span class="pf-chip"><i class="ti tabler-file-type-pdf"></i> {{ $card['materials_count'] }} ملف</span>
                                @if($card['next_exam'])<span class="pf-chip pf-chip--gold"><i class="ti tabler-checklist"></i> امتحان</span>@endif
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if($platformEnabled)
        <div class="pf-card mb-4">
            <div class="pf-card__head"><h2><i class="ti tabler-chart-line"></i> تقدمك الأكاديمي</h2></div>
            <div class="pf-card__body">
                @include('livewire.student.partials.academic-progress')
            </div>
        </div>
    @endif

    @if($walletTransactions->isNotEmpty())
        <div class="pf-card mb-4">
            <div class="pf-card__head"><h2><i class="ti tabler-receipt"></i> آخر حركات المحفظة</h2></div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>التاريخ</th><th>النوع</th><th>المبلغ</th><th class="d-none d-md-table-cell">البيان</th></tr>
                    </thead>
                    <tbody>
                        @foreach($walletTransactions as $transaction)
                            <tr>
                                <td class="text-nowrap small">{{ $transaction->created_at->format('Y-m-d') }}</td>
                                <td><span class="badge {{ $transaction->type->value === 'deposit' ? 'bg-label-success' : 'bg-label-danger' }}">{{ $transaction->type->label() }}</span></td>
                                <td class="fw-bold text-nowrap {{ $transaction->type->value === 'deposit' ? 'text-success' : 'text-danger' }}">{{ $transaction->type->value === 'deposit' ? '+' : '-' }}{{ number_format($transaction->amount, 2) }}</td>
                                <td class="d-none d-md-table-cell small">{{ $transaction->reason }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @livewire('student.exam-schedule')
</div>
