<div>
    <a href="{{ route('student.courses.index', $isCurrent ? [] : ['term' => $term->key()]) }}" class="pf-back"><i class="ti tabler-arrow-right"></i> موادي</a>

    <div class="pf-hero mb-4" style="background: linear-gradient(135deg, {{ \App\Support\CourseColor::for($course->code) }}, #0e3426)">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2 position-relative" style="z-index: 1">
            <span class="pf-chip" dir="ltr">{{ $course->code }}</span>
            <span class="pf-chip">{{ $course->hours }} ساعات معتمدة</span>
            <span class="pf-chip">{{ $term->label() }}</span>
        </div>
        <h1 class="position-relative" style="z-index: 1">{{ $course->name }}</h1>
        <p class="position-relative" style="z-index: 1">
            <i class="ti tabler-user"></i>
            {{ $instructors->map->displayName()->implode('، ') ?: 'لم يُحدد دكتور المادة بعد' }}
        </p>
    </div>

    @unless($isCurrent)
        <div class="alert alert-info d-flex align-items-center gap-2 mb-3">
            <i class="ti tabler-archive fs-4"></i>
            <span>أنت تتصفح أرشيف {{ $term->label() }} — المحتوى متاح للمذاكرة فقط.</span>
        </div>
    @endunless

    <div class="pf-tabs" role="tablist">
        <button type="button" class="pf-tab {{ $tab === 'content' ? 'active' : '' }}" wire:click="setTab('content')" role="tab">
            <i class="ti tabler-files"></i> المحتوى <span class="badge rounded-pill {{ $tab === 'content' ? 'bg-white text-primary' : 'bg-label-primary' }}">{{ $materialsCount }}</span>
        </button>
        @if($isCurrent)
            <button type="button" class="pf-tab {{ $tab === 'exams' ? 'active' : '' }}" wire:click="setTab('exams')" role="tab">
                <i class="ti tabler-checklist"></i> الامتحانات @if($exams->isNotEmpty())<span class="badge rounded-pill {{ $tab === 'exams' ? 'bg-white text-primary' : 'bg-label-primary' }}">{{ $exams->count() }}</span>@endif
            </button>
        @endif
        <button type="button" class="pf-tab {{ $tab === 'about' ? 'active' : '' }}" wire:click="setTab('about')" role="tab">
            <i class="ti tabler-info-circle"></i> عن المادة
        </button>
    </div>

    <div wire:loading.delay wire:target="setTab" class="pf-card p-4 mb-3"><div class="pf-skeleton" style="height: 8rem"></div></div>

    <div wire:loading.remove wire:target="setTab">
        @if($tab === 'content')
            @forelse($sections as $sectionTitle => $items)
                <section class="pf-card mb-3" wire:key="section-{{ md5($sectionTitle) }}">
                    <div class="pf-card__head">
                        <h2><i class="ti tabler-folder"></i> {{ $sectionTitle }}</h2>
                        <span class="text-muted small">{{ $items->count() }} ملف</span>
                    </div>
                    <ul class="pf-list">
                        @foreach($items as $material)
                            <li class="pf-list__item" wire:key="material-{{ $material->id }}">
                                <span class="pf-list__icon pf-list__icon--pdf"><i class="ti tabler-file-type-pdf"></i></span>
                                <div class="pf-list__main">
                                    <p class="pf-list__title">
                                        {{ $material->title }}
                                        @if($platform->isNew($material))
                                            <span class="pf-chip pf-chip--gold ms-1" style="font-size: .7rem">جديد</span>
                                        @elseif($material->viewed)
                                            <span class="text-success ms-1" title="تمت المشاهدة"><i class="ti tabler-circle-check"></i></span>
                                        @endif
                                    </p>
                                    @if($material->description)
                                        <p class="pf-list__sub mb-1">{{ $material->description }}</p>
                                    @endif
                                    <p class="pf-list__sub">
                                        <span><i class="ti tabler-calendar"></i> {{ arDate($material->published_at ?? $material->created_at, 'j F Y') }}</span>
                                        <span><i class="ti tabler-database"></i> {{ $material->humanSize() }}</span>
                                        @unless($material->isDownloadable())
                                            <span><i class="ti tabler-lock"></i> عرض فقط</span>
                                        @endunless
                                    </p>
                                </div>
                                <div class="pf-list__actions">
                                    <a href="{{ route('student.materials.show', $material->id) }}" class="btn btn-primary btn-sm btn-icon-text"><i class="ti tabler-eye"></i> عرض</a>
                                    @if($material->isDownloadable())
                                        <a href="{{ route('student.materials.download', $material->id) }}" class="btn btn-label-primary btn-sm btn-icon-text"><i class="ti tabler-download"></i> تحميل</a>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @empty
                <div class="pf-card">
                    <div class="pf-empty">
                        <div class="pf-empty__icon"><i class="ti tabler-folder-open"></i></div>
                        <h3>لا يوجد محتوى بعد</h3>
                        <p>لم يرفع دكتور المادة أي ملفات حتى الآن، وستظهر هنا فور إضافتها.</p>
                    </div>
                </div>
            @endforelse
        @elseif($tab === 'exams' && $isCurrent)
            <div class="pf-card">
                @if($exams->isEmpty())
                    <div class="pf-empty">
                        <div class="pf-empty__icon"><i class="ti tabler-checklist"></i></div>
                        <h3>لا توجد امتحانات</h3>
                        <p>لم يُنشر أي امتحان لهذه المادة حتى الآن.</p>
                    </div>
                @else
                    <ul class="pf-list">
                        @foreach($exams as $exam)
                            @php($attempt = $attempts->get($exam->id))
                            <li class="pf-list__item" wire:key="exam-{{ $exam->id }}">
                                <span class="pf-list__icon pf-list__icon--gold"><i class="ti tabler-checklist"></i></span>
                                <div class="pf-list__main">
                                    <p class="pf-list__title">{{ $exam->title }}</p>
                                    <p class="pf-list__sub">
                                        <span><i class="ti tabler-help-circle"></i> {{ $exam->questions_count }} سؤال</span>
                                        <span><i class="ti tabler-clock"></i> {{ $exam->duration_minutes }} دقيقة</span>
                                    </p>
                                    <div class="mt-2">@include('partials.platform.exam-status', ['exam' => $exam, 'attempt' => $attempt])</div>
                                </div>
                                <div class="pf-list__actions">
                                    @if(($attempt && ! $attempt->isFinished()) || (! $attempt && $exam->isOpen()) || $retakable->contains($exam->id))
                                        <a href="{{ route('student.exams.take', $exam->id) }}" class="btn btn-gold btn-sm btn-icon-text"><i class="ti tabler-player-play"></i> {{ $retakable->contains($exam->id) ? 'محاولة جديدة' : ($attempt ? 'استكمال' : 'ابدأ') }}</a>
                                    @elseif($attempt && $exam->resultsVisible())
                                        <a href="{{ route('student.exams.take', $exam->id) }}" class="btn btn-label-primary btn-sm btn-icon-text"><i class="ti tabler-report"></i> النتيجة</a>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @else
            <div class="row g-3">
                <div class="col-lg-6">
                    <div class="pf-card h-100">
                        <div class="pf-card__head"><h2><i class="ti tabler-users"></i> أعضاء هيئة التدريس</h2></div>
                        <div class="pf-card__body">
                            @forelse($instructors as $instructor)
                                <div class="d-flex align-items-center gap-3 {{ ! $loop->last ? 'mb-3' : '' }}">
                                    <span class="pf-avatar">{{ mb_substr($instructor->name, 0, 1) }}</span>
                                    <div>
                                        <div class="fw-bold">{{ $instructor->displayName() }}</div>
                                        <small class="text-muted">{{ $instructor->title?->label() }}</small>
                                    </div>
                                </div>
                            @empty
                                <p class="text-muted mb-0">لم يُحدد دكتور المادة بعد.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="pf-card h-100">
                        <div class="pf-card__head"><h2><i class="ti tabler-calendar-time"></i> مواعيد المحاضرات</h2></div>
                        <div class="pf-card__body">
                            @forelse($lectures as $lecture)
                                <div class="d-flex align-items-center justify-content-between gap-2 {{ ! $loop->last ? 'border-bottom pb-2 mb-2' : '' }}">
                                    <div>
                                        <div class="fw-bold">{{ $lecture->day->label() }}</div>
                                        <small class="text-muted"><i class="ti tabler-map-pin"></i> {{ $lecture->venue?->name ?? '—' }}</small>
                                    </div>
                                    <span class="pf-chip">{{ \App\Services\Platform\TimetableService::formatTime($lecture->start_time) }} – {{ \App\Services\Platform\TimetableService::formatTime($lecture->end_time) }}</span>
                                </div>
                            @empty
                                <p class="text-muted mb-0">{{ $isCurrent ? 'لم تُحدد مواعيد محاضرات هذه المادة لسكشنك بعد.' : 'غير متاح لترم سابق.' }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>
                <div class="col-12">
                    <div class="pf-card">
                        <div class="pf-card__body d-flex flex-wrap gap-2">
                            <span class="pf-chip pf-chip--muted"><i class="ti tabler-building"></i> {{ $course->specialization?->name ?? '—' }}</span>
                            @if($course->level)<span class="pf-chip pf-chip--muted"><i class="ti tabler-stairs"></i> {{ $course->level->name }}</span>@endif
                            <span class="pf-chip pf-chip--muted"><i class="ti tabler-clock-hour-3"></i> {{ $course->hours }} ساعات معتمدة</span>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
