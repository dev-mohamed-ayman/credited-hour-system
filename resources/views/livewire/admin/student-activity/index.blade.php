<div>
    @unless($studentId)
        <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between mb-4 gap-3">
            <div>
                <h4 class="mb-0 fw-bold text-heading">سجل حركات الطلاب</h4>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-style1 mb-0 small">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">الرئيسية</a></li>
                        <li class="breadcrumb-item active">سجل حركات الطلاب</li>
                    </ol>
                </nav>
            </div>
        </div>
    @endunless

    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3">
                @unless($studentId)
                    <div class="col-md-4">
                        <label for="activitySearch" class="form-label fw-bold">الطالب</label>
                        <input type="text" wire:model.live.debounce.400ms="search" id="activitySearch" class="form-control" placeholder="الكود أو الاسم أو الرقم القومي">
                    </div>
                @endunless
                <div class="col-md-2">
                    <label for="activityEvent" class="form-label fw-bold">نوع الحركة</label>
                    <select wire:model.live="event" id="activityEvent" class="form-select">
                        <option value="">الكل</option>
                        @foreach($events as $option)
                            <option value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="activitySubject" class="form-label fw-bold">القسم</label>
                    <select wire:model.live="subjectType" id="activitySubject" class="form-select">
                        <option value="">الكل</option>
                        @foreach($subjectTypes as $type => $label)
                            <option value="{{ $type }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="activityCauserType" class="form-label fw-bold">نفذها</label>
                    <select wire:model.live="causerType" id="activityCauserType" class="form-select">
                        <option value="">الكل</option>
                        @foreach($causerTypes as $type => $label)
                            <option value="{{ $type }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                @if($causers->isNotEmpty())
                    <div class="col-md-3">
                        <label for="activityCauser" class="form-label fw-bold">المستخدم</label>
                        <select wire:model.live="causerId" id="activityCauser" class="form-select">
                            <option value="">الكل</option>
                            @foreach($causers as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="col-md-2">
                    <label for="activityFrom" class="form-label fw-bold">من تاريخ</label>
                    <input type="date" wire:model.live="dateFrom" id="activityFrom" class="form-control">
                </div>
                <div class="col-md-2">
                    <label for="activityTo" class="form-label fw-bold">إلى تاريخ</label>
                    <input type="date" wire:model.live="dateTo" id="activityTo" class="form-control">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="button" class="btn btn-label-secondary w-100" wire:click="resetFilters">
                        <i class="ti tabler-filter-off me-1"></i> مسح الفلاتر
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between border-bottom">
            <h5 class="card-title mb-0">سجل الحركات</h5>
            <span class="badge bg-label-primary fs-6">عدد الحركات: {{ $activities->total() }}</span>
        </div>
        <div class="table-responsive text-nowrap">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        @if(in_array('date', $activityColumns, true))
                        <th>التاريخ</th>
                        @endif
                        @unless($studentId)
                            @if(in_array('student', $activityColumns, true))
                            <th>الطالب</th>
                            @endif
                        @endunless
                        @if(in_array('action', $activityColumns, true))
                        <th>الحركة</th>
                        @endif
                        @if(in_array('category', $activityColumns, true))
                        <th>القسم</th>
                        @endif
                        @if(in_array('performed_by', $activityColumns, true))
                        <th>نفذها</th>
                        @endif
                        @if(in_array('source', $activityColumns, true))
                        <th>المصدر</th>
                        @endif
                        @can('student_activities.details')
                        <th class="text-center">التفاصيل</th>
                        @endcan
                    </tr>
                </thead>
                @php
                    $activityColspan = count(array_diff($activityColumns, $studentId ? ['student'] : [])) + (auth()->user()->can('student_activities.details') ? 1 : 0);
                @endphp
                @forelse($activities as $activity)
                    @php($changes = $activity->changeRows($references))
                    <tbody x-data="{ open: false }" wire:key="activity-{{ $activity->id }}" class="border-top">
                        <tr>
                            @if(in_array('date', $activityColumns, true))
                            <td>
                                <span class="d-block">{{ $activity->created_at?->format('Y-m-d') }}</span>
                                <small class="text-muted">{{ $activity->created_at?->format('h:i:s A') }}</small>
                            </td>
                            @endif
                            @unless($studentId)
                                @if(in_array('student', $activityColumns, true))
                                <td>
                                    @if($activity->student)
                                        <a href="{{ auth()->user()->can('student_profile.view') ? route('students.show', $activity->student) : 'javascript:;' }}\" class="text-heading fw-medium">{{ $activity->student->name }}</a>
                                        <small class="d-block text-muted">{{ $activity->student->username }}</small>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                @endif
                            @endunless
                            @if(in_array('action', $activityColumns, true))
                            <td><span class="badge bg-label-{{ $activity->event->color() }}">{{ $activity->event->label() }}</span></td>
                            @endif
                            @if(in_array('category', $activityColumns, true))
                            <td>
                                {{ $activity->subjectLabel() }}
                                @if($activity->subject_id)
                                    <small class="text-muted">#{{ $activity->subject_id }}</small>
                                @endif
                            </td>
                            @endif
                            @if(in_array('performed_by', $activityColumns, true))
                            <td>
                                <span class="d-block fw-medium">{{ $activity->causer_name ?? 'النظام' }}</span>
                                <small class="text-muted">{{ $activity->causerTypeLabel() }}</small>
                            </td>
                            @endif
                            @if(in_array('source', $activityColumns, true))
                            <td class="text-wrap" style="max-width: 260px">
                                <small class="d-block text-muted" dir="ltr">{{ $activity->source ?? '—' }}</small>
                                @if($activity->ip_address)
                                    <small class="d-block text-muted" dir="ltr">IP: {{ $activity->ip_address }}</small>
                                @endif
                            </td>
                            @endif
                            @can('student_activities.details')
                            <td class="text-center">
                                @if($changes !== [] || $activity->url)
                                    <button type="button" class="btn btn-sm btn-icon btn-label-primary" x-on:click="open = ! open" title="عرض التفاصيل">
                                        <i class="ti" x-bind:class="open ? 'tabler-chevron-up' : 'tabler-chevron-down'"></i>
                                    </button>
                                @endif
                            </td>
                            @endcan
                        </tr>
                        @can('student_activities.details')
                        <tr x-show="open" x-cloak>
                            <td colspan="{{ $activityColspan }}" class="bg-lighter">
                                @if($changes !== [])
                                    <table class="table table-sm table-bordered mb-2 bg-white">
                                        <thead>
                                            <tr>
                                                <th style="width: 30%">الحقل</th>
                                                @if($activity->event !== \App\Enums\Student\StudentActivityEvent::CREATED)
                                                    <th>القيمة السابقة</th>
                                                @endif
                                                @if($activity->event !== \App\Enums\Student\StudentActivityEvent::DELETED)
                                                    <th>القيمة الجديدة</th>
                                                @endif
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($changes as $change)
                                                <tr>
                                                    <td class="fw-medium">{{ $change['label'] }}</td>
                                                    @if($activity->event !== \App\Enums\Student\StudentActivityEvent::CREATED)
                                                        <td class="text-wrap text-danger">{{ $change['old'] }}</td>
                                                    @endif
                                                    @if($activity->event !== \App\Enums\Student\StudentActivityEvent::DELETED)
                                                        <td class="text-wrap text-success">{{ $change['new'] }}</td>
                                                    @endif
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                @endif
                                @if($activity->url)
                                    <small class="d-block text-muted text-wrap" dir="ltr">{{ $activity->url }}</small>
                                @endif
                                @if($activity->user_agent)
                                    <small class="d-block text-muted text-wrap" dir="ltr">{{ $activity->user_agent }}</small>
                                @endif
                            </td>
                        </tr>
                        @endcan
                    </tbody>
                @empty
                    <tbody>
                        <tr>
                            <td colspan="{{ $activityColspan }}" class="text-center text-muted py-4">لا توجد حركات مسجلة.</td>
                        </tr>
                    </tbody>
                @endforelse
            </table>
        </div>
        @if($activities->hasPages())
            <div class="card-footer">{{ $activities->links() }}</div>
        @endif
    </div>
</div>
