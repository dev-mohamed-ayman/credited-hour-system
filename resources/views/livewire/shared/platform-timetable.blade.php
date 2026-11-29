<div x-data="{ day: @js($todayKey && isset($days[$todayKey]) ? $todayKey : array_key_first($days)) }">
    <div class="pf-page-head">
        <div>
            <h1>جدولي الدراسي</h1>
            <p>{{ $term?->label() ?? 'لا يوجد ترم مفعّل' }}{{ $subtitle ? ' · '.$subtitle : '' }}</p>
        </div>
        @if($lecturesCount > 0)
            <button type="button" class="btn btn-label-primary btn-icon-text pf-no-print" onclick="window.print()"><i class="ti tabler-printer"></i> طباعة</button>
        @endif
    </div>

    @if($lecturesCount === 0)
        <div class="pf-card">
            <div class="pf-empty">
                <div class="pf-empty__icon"><i class="ti tabler-calendar-off"></i></div>
                <h3>{{ $emptyTitle }}</h3>
                <p>{{ $emptyText }}</p>
            </div>
        </div>
    @else
        <div class="pf-daypicker pf-no-print" role="tablist">
            @foreach($days as $dayKey => $dayLectures)
                <button type="button" :class="{ 'active': day === '{{ $dayKey }}' }" @click="day = '{{ $dayKey }}'" role="tab">
                    {{ \App\Enums\DayOfWeek::from($dayKey)->label() }}
                    @if($dayLectures->isNotEmpty())<span class="pf-dot"></span>@endif
                </button>
            @endforeach
        </div>

        <div class="pf-tt">
            @foreach($days as $dayKey => $dayLectures)
                <div class="pf-tt__day {{ $dayKey === $todayKey ? 'is-today' : '' }}" :class="{ 'is-selected': day === '{{ $dayKey }}' }">
                    <div class="pf-tt__day-head">
                        {{ \App\Enums\DayOfWeek::from($dayKey)->label() }}
                        @if($dayKey === $todayKey)<small class="d-block fw-normal">اليوم</small>@endif
                    </div>
                    <div class="pf-tt__slots">
                        @forelse($dayLectures as $lecture)
                            @php($isNow = $dayKey === $todayKey && now()->format('H:i:s') >= $lecture->start_time && now()->format('H:i:s') < $lecture->end_time)
                            <div class="pf-slot {{ $isNow ? 'is-now' : '' }}" style="--course-color: {{ \App\Support\CourseColor::for($lecture->course?->code) }}">
                                <div class="pf-slot__time">{{ \App\Services\Platform\TimetableService::formatTime($lecture->start_time) }} – {{ \App\Services\Platform\TimetableService::formatTime($lecture->end_time) }}</div>
                                <div class="pf-slot__name">{{ $lecture->course?->name }}</div>
                                <div class="pf-slot__meta"><i class="ti tabler-map-pin"></i> {{ $lecture->venue?->name ?? '—' }}</div>
                                @if($showSections && ! empty($lecture->section_numbers))
                                    <div class="pf-slot__meta"><i class="ti tabler-users"></i> {{ $lecture->sectionNumbersLabel() }}</div>
                                @endif
                                @if($isNow)<span class="pf-chip pf-chip--gold mt-1" style="font-size: .7rem">الآن</span>@endif
                            </div>
                        @empty
                            <div class="pf-tt__free"><i class="ti tabler-mood-smile d-block fs-3 mb-1"></i> لا محاضرات</div>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
