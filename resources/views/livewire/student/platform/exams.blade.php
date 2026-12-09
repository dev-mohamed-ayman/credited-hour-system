<div wire:poll.60s>
    <div class="pf-page-head">
        <div>
            <h1>الامتحانات</h1>
            <p>امتحانات موادك على المنصة {{ $term ? '— '.$term->label() : '' }}</p>
        </div>
    </div>

    @if($total === 0)
        <div class="pf-card">
            <div class="pf-empty">
                <div class="pf-empty__icon"><i class="ti tabler-checklist"></i></div>
                <h3>لا توجد امتحانات حاليًا</h3>
                <p>عندما ينشر دكاترة موادك امتحانات ستجدها هنا مع مواعيدها.</p>
            </div>
        </div>
    @else
        @php
            $sections = [
                'available' => ['title' => 'متاحة الآن', 'icon' => 'tabler-bolt', 'empty' => 'لا توجد امتحانات متاحة الآن.'],
                'upcoming' => ['title' => 'القادمة', 'icon' => 'tabler-calendar-event', 'empty' => 'لا توجد امتحانات قادمة.'],
                'finished' => ['title' => 'السابقة', 'icon' => 'tabler-history', 'empty' => 'لا توجد امتحانات سابقة.'],
            ];
        @endphp
        @foreach($sections as $key => $section)
            @continue($key !== 'available' && $groups[$key]->isEmpty())
            <section class="mb-4">
                <h2 class="pf-section-title"><i class="ti {{ $section['icon'] }}"></i> {{ $section['title'] }} <span class="badge bg-label-secondary rounded-pill">{{ $groups[$key]->count() }}</span></h2>
                <div class="pf-card">
                    @if($groups[$key]->isEmpty())
                        <p class="text-muted text-center py-4 mb-0">{{ $section['empty'] }}</p>
                    @else
                        <ul class="pf-list">
                            @foreach($groups[$key] as $exam)
                                @php $attempt = $attempts->get($exam->id); @endphp
                                <li class="pf-list__item" wire:key="exam-row-{{ $exam->id }}">
                                    <span class="pf-list__icon" style="background: color-mix(in srgb, {{ \App\Support\CourseColor::for($exam->course?->code) }} 12%, #fff); color: {{ \App\Support\CourseColor::for($exam->course?->code) }}"><i class="ti tabler-checklist"></i></span>
                                    <div class="pf-list__main">
                                        <p class="pf-list__title">{{ $exam->title }}</p>
                                        <p class="pf-list__sub">
                                            <span><i class="ti tabler-book"></i> {{ $exam->course?->name }}</span>
                                            <span><i class="ti tabler-help-circle"></i> {{ $exam->questions_count }} سؤال</span>
                                            <span><i class="ti tabler-clock"></i> {{ $exam->duration_minutes }} دقيقة</span>
                                        </p>
                                        <div class="mt-2">@include('partials.platform.exam-status', ['exam' => $exam, 'attempt' => $attempt])</div>
                                    </div>
                                    <div class="pf-list__actions">
                                        @if($key === 'available')
                                            <a href="{{ route('student.exams.take', $exam->id) }}" class="btn btn-gold btn-icon-text"><i class="ti tabler-player-play"></i> {{ $retakable->contains($exam->id) ? 'محاولة جديدة' : ($attempt ? 'استكمال الامتحان' : 'ابدأ الامتحان') }}</a>
                                        @elseif($attempt && $attempt->isFinished())
                                            <a href="{{ route('student.exams.take', $exam->id) }}" class="btn btn-label-primary btn-sm btn-icon-text"><i class="ti tabler-report"></i> التفاصيل</a>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>
        @endforeach
    @endif
</div>
