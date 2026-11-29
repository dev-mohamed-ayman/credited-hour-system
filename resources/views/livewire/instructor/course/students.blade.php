<div>
    @include('livewire.instructor.partials.course-header')

    <div class="pf-card">
        <div class="pf-card__head flex-wrap">
            <h2><i class="ti tabler-users"></i> الطلاب المسجلون ({{ $students->count() }})</h2>
            <input type="search" class="form-control" style="max-width: 18rem" placeholder="بحث بالاسم أو الكود..." wire:model.live.debounce.300ms="search">
        </div>
        @if($students->isEmpty())
            <div class="pf-empty">
                <div class="pf-empty__icon"><i class="ti tabler-users"></i></div>
                <h3>لا يوجد طلاب</h3>
                <p>يظهر هنا الطلاب الذين اعتُمد تسجيلهم في المادة هذا الترم.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>الطالب</th>
                            <th class="text-center">السكشن</th>
                            <th class="text-center">الملفات المشاهدة</th>
                            <th class="text-center">الامتحانات</th>
                            <th class="text-center d-none d-md-table-cell">آخر نشاط</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($students as $student)
                            @php($views = $viewed->get($student->id))
                            @php($examStat = $examStats->get($student->id))
                            <tr wire:key="course-student-{{ $student->id }}">
                                <td><div class="fw-semibold">{{ $student->name }}</div><small class="text-muted" dir="ltr">{{ $student->username }}</small></td>
                                <td class="text-center">{{ $student->section_number ?? '—' }}</td>
                                <td class="text-center">
                                    @php($ratio = $materialsCount > 0 ? round(($views->total ?? 0) / $materialsCount * 100) : 0)
                                    <span class="badge {{ $ratio >= 75 ? 'bg-label-success' : ($ratio >= 30 ? 'bg-label-warning' : 'bg-label-danger') }}">{{ $views->total ?? 0 }} / {{ $materialsCount }}</span>
                                </td>
                                <td class="text-center small">
                                    {{ $examStat->total ?? 0 }} / {{ $examsCount }}
                                    @if($examStat && $examStat->average !== null)<span class="text-muted">(متوسط {{ formatMark($examStat->average) }})</span>@endif
                                </td>
                                <td class="text-center d-none d-md-table-cell small text-muted">{{ $views?->last_seen ? arDiff(\Illuminate\Support\Carbon::parse($views->last_seen)) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
