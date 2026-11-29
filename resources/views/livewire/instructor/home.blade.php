<div wire:poll.60s>
    <section class="pf-hero mb-4">
        <div class="position-relative" style="z-index: 1">
            <p class="mb-1">{{ (int) now()->format('G') < 12 ? 'صباح الخير' : 'مساء الخير' }} 👋</p>
            <h1>{{ $instructor->displayName() }}</h1>
            <p>{{ $term ? $term->label() : 'لا يوجد ترم دراسي مفعّل حاليًا' }}</p>
        </div>
        <div class="pf-hero__stats mt-3">
            <div class="pf-hero__stat"><span>موادي</span><strong>{{ $courses->count() }}</strong></div>
            <div class="pf-hero__stat"><span>إجمالي الطلاب</span><strong>{{ $stats->sum('students') }}</strong></div>
            <div class="pf-hero__stat"><span>محاضرات اليوم</span><strong>{{ $todayLectures->count() }}</strong></div>
        </div>
    </section>

    @if($liveExams->isNotEmpty())
        <div class="pf-card mb-4">
            <div class="pf-card__head"><h2><i class="ti tabler-bolt"></i> امتحانات جارية وقادمة</h2></div>
            <ul class="pf-list">
                @foreach($liveExams as $exam)
                    <li class="pf-list__item">
                        <span class="pf-list__icon pf-list__icon--gold"><i class="ti tabler-checklist"></i></span>
                        <div class="pf-list__main">
                            <p class="pf-list__title">{{ $exam->title }} <small class="text-muted">— {{ $exam->course?->name }}</small></p>
                            <p class="pf-list__sub">
                                @if($exam->isOpen())
                                    <span class="text-danger fw-semibold"><i class="ti tabler-point-filled"></i> جاري الآن حتى {{ arDate($exam->ends_at, 'g:i A') }}</span>
                                    <span><i class="ti tabler-users"></i> بدأ {{ $exam->started_count }} · سلّم {{ $exam->submitted_count }}</span>
                                @else
                                    <span><i class="ti tabler-calendar"></i> يبدأ {{ arDate($exam->starts_at, 'l j F — g:i A') }}</span>
                                @endif
                            </p>
                        </div>
                        <div class="pf-list__actions">
                            <a href="{{ route('instructor.exams.results', $exam) }}" class="btn btn-label-primary btn-sm btn-icon-text"><i class="ti tabler-chart-bar"></i> المتابعة</a>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h2 class="pf-section-title mb-0"><i class="ti tabler-books"></i> مواد الترم الحالي</h2>
    </div>

    @if($courses->isEmpty())
        <div class="pf-card mb-4">
            <div class="pf-empty">
                <div class="pf-empty__icon"><i class="ti tabler-books-off"></i></div>
                <h3>لا توجد مواد مسندة إليك في هذا الترم</h3>
                <p>تواصل مع إدارة المعهد لربط حسابك بالمواد التي تدرّسها.</p>
            </div>
        </div>
    @else
        <div class="pf-course-grid mb-4">
            @foreach($courses as $course)
                @php($courseStats = $stats[$course->id])
                <a href="{{ route('instructor.courses.materials', $course) }}" class="pf-course" style="--course-color: {{ \App\Support\CourseColor::for($course->code) }}" wire:key="instructor-course-{{ $course->id }}">
                    <div class="pf-course__band"><span class="pf-course__code">{{ $course->code }}</span><i class="ti tabler-book-2 fs-3 opacity-75"></i></div>
                    <div class="pf-course__body">
                        <h3 class="pf-course__name">{{ $course->name }}</h3>
                        <div class="pf-course__meta">
                            <span class="pf-chip"><i class="ti tabler-users"></i> {{ $courseStats['students'] }} طالب</span>
                            <span class="pf-chip pf-chip--muted"><i class="ti tabler-file-type-pdf"></i> {{ $courseStats['materials'] }} ملف</span>
                            <span class="pf-chip pf-chip--muted"><i class="ti tabler-database"></i> {{ $courseStats['questions'] }} سؤال</span>
                            <span class="pf-chip pf-chip--gold"><i class="ti tabler-checklist"></i> {{ $courseStats['exams'] }} امتحان</span>
                        </div>
                        <div class="pf-course__foot"><span>إدارة المادة</span><i class="ti tabler-chevron-left"></i></div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="pf-card h-100">
                <div class="pf-card__head">
                    <h2><i class="ti tabler-calendar-time"></i> محاضرات اليوم</h2>
                    <a href="{{ route('instructor.timetable') }}" class="pf-link small">جدولي <i class="ti tabler-chevron-left"></i></a>
                </div>
                @if($todayLectures->isEmpty())
                    <p class="text-muted text-center py-4 mb-0">لا توجد محاضرات اليوم</p>
                @else
                    <ul class="pf-list">
                        @foreach($todayLectures as $lecture)
                            <li class="pf-list__item">
                                <span class="pf-list__icon"><i class="ti tabler-presentation"></i></span>
                                <div class="pf-list__main">
                                    <p class="pf-list__title">{{ $lecture->course?->name }}</p>
                                    <p class="pf-list__sub"><span><i class="ti tabler-map-pin"></i> {{ $lecture->venue?->name }}</span>@if(! empty($lecture->section_numbers))<span>{{ $lecture->sectionNumbersLabel() }}</span>@endif</p>
                                </div>
                                <span class="pf-chip pf-chip--muted">{{ \App\Services\Platform\TimetableService::formatTime($lecture->start_time) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
        @if($previousCourses->isNotEmpty())
            <div class="col-lg-6">
                <div class="pf-card h-100">
                    <div class="pf-card__head"><h2><i class="ti tabler-archive"></i> مواد ترمات سابقة</h2></div>
                    <ul class="pf-list">
                        @foreach($previousCourses as $assignment)
                            <li class="pf-list__item">
                                <span class="pf-list__icon"><i class="ti tabler-book"></i></span>
                                <div class="pf-list__main"><p class="pf-list__title">{{ $assignment->course?->name }}</p><p class="pf-list__sub">{{ $assignment->semester->label() }}</p></div>
                                <a href="{{ route('instructor.courses.materials', [$assignment->course_id, 'term' => $assignment->year_id.':'.$assignment->semester->value]) }}" class="btn btn-sm btn-label-secondary">فتح</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
    </div>
</div>
