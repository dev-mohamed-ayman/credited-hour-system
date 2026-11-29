{{-- @param Course $course, AcademicTerm $term, Collection $terms, bool $isCurrentTerm, string $activeTab --}}
<a href="{{ route('instructor.home') }}" class="pf-back"><i class="ti tabler-arrow-right"></i> موادي</a>

<div class="pf-hero mb-4" style="background: linear-gradient(135deg, {{ \App\Support\CourseColor::for($course->code) }}, #0e3426)">
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 position-relative" style="z-index: 1">
        <div>
            <div class="d-flex flex-wrap gap-2 mb-2">
                <span class="pf-chip" dir="ltr">{{ $course->code }}</span>
                <span class="pf-chip">{{ $course->hours }} ساعات</span>
            </div>
            <h1 class="mb-0">{{ $course->name }}</h1>
        </div>
        @if($terms->count() > 1)
            <select class="form-select w-auto" onchange="window.location = this.value" aria-label="الترم">
                @foreach($terms as $option)
                    <option value="{{ request()->url() }}?term={{ $option->key() }}" @selected($option->equals($term))>{{ $option->label() }}</option>
                @endforeach
            </select>
        @else
            <span class="pf-chip">{{ $term->label() }}</span>
        @endif
    </div>
</div>

@unless($isCurrentTerm)
    <div class="alert alert-info d-flex align-items-center gap-2"><i class="ti tabler-archive fs-4"></i> أنت تتصفح أرشيف {{ $term->label() }}.</div>
@endunless

@php
    $tabs = [
        'materials' => ['label' => 'المحتوى', 'icon' => 'tabler-files', 'route' => 'instructor.courses.materials'],
        'questions' => ['label' => 'بنك الأسئلة', 'icon' => 'tabler-database', 'route' => 'instructor.courses.questions'],
        'exams' => ['label' => 'الامتحانات', 'icon' => 'tabler-checklist', 'route' => 'instructor.courses.exams'],
        'announcements' => ['label' => 'الإعلانات', 'icon' => 'tabler-speakerphone', 'route' => 'instructor.courses.announcements'],
        'students' => ['label' => 'الطلاب', 'icon' => 'tabler-users', 'route' => 'instructor.courses.students'],
        'surveys' => ['label' => 'الاستبيانات', 'icon' => 'tabler-clipboard-text', 'route' => 'instructor.courses.surveys'],
    ];
@endphp
<nav class="pf-tabs" aria-label="أقسام المادة">
    @foreach($tabs as $key => $tab)
        <a href="{{ route($tab['route'], [$course->id, 'term' => $term->key()]) }}" class="pf-tab {{ $activeTab === $key ? 'active' : '' }}" @if($activeTab === $key) aria-current="page" @endif>
            <i class="ti {{ $tab['icon'] }}"></i> {{ $tab['label'] }}
        </a>
    @endforeach
</nav>
