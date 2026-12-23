<div>
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="mb-0 fw-bold text-heading">توزيع المواد على أعضاء هيئة التدريس</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb breadcrumb-style1 mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('instructors.index') }}">أعضاء هيئة التدريس</a></li>
                    <li class="breadcrumb-item active">توزيع المواد</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <select wire:model.live="termKey" class="form-select w-auto">
                @foreach($terms as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <button type="button" class="btn btn-label-primary" wire:loading.attr="disabled" wire:target="copyFromPreviousTerm"
                    onclick="confirmAction('نسخ التوزيع', 'سيتم نسخ تعيينات الترم السابق لهذا الترم (بدون حذف أي تعيين موجود). متابعة؟', () => @this.call('copyFromPreviousTerm'))">
                <i class="ti tabler-copy me-1"></i> نسخ من الترم السابق
            </button>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">بحث</label>
                    <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="كود أو اسم المادة">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label">التخصص</label>
                    <select wire:model.live="specialization_id" class="form-select">
                        <option value="">الكل</option>
                        @foreach($specializations as $specialization)
                            <option value="{{ $specialization->id }}">{{ $specialization->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label">الفرقة</label>
                    <select wire:model.live="level_id" class="form-select">
                        <option value="">الكل</option>
                        @foreach($levels as $level)
                            <option value="{{ $level->id }}">{{ $level->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" id="onlyTermCourses" wire:model.live="onlyTermCourses">
                        <label class="form-check-label" for="onlyTermCourses">مواد هذا الفصل الدراسي فقط</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($unassignedCount > 0)
        <div class="alert alert-warning d-flex align-items-center gap-2">
            <i class="ti tabler-alert-triangle"></i>
            يوجد <strong>{{ $unassignedCount }}</strong> مادة بدون دكتور في هذا الترم — طلابها لن يجدوا محتوى أو امتحانات.
        </div>
    @endif

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                <tr>
                    <th>المادة</th>
                    <th class="d-none d-md-table-cell">التخصص / الفرقة</th>
                    <th>الدكاترة</th>
                    <th class="text-center">تعديل</th>
                </tr>
                </thead>
                <tbody>
                @forelse($courses as $course)
                    <tr wire:key="assign-row-{{ $course->id }}">
                        <td>
                            <span class="badge bg-label-primary me-1">{{ $course->code }}</span>
                            <span class="fw-medium">{{ $course->name }}</span>
                        </td>
                        <td class="d-none d-md-table-cell small text-muted">{{ $course->specialization?->name }}{{ $course->level ? ' · '.$course->level->name : '' }}</td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                @forelse($assignments->get($course->id, collect()) as $assignment)
                                    <span class="badge {{ $assignment->instructor->is_active ? 'bg-label-success' : 'bg-label-secondary' }}">{{ $assignment->instructor->displayName() }}</span>
                                @empty
                                    <span class="badge bg-label-warning">غير معيّن</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-icon btn-label-primary" wire:click="edit({{ $course->id }})" wire:loading.attr="disabled" title="تعديل">
                                <i class="ti tabler-user-edit"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-6">لا توجد مواد مطابقة</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($editingCourse)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,.45)" wire:keydown.escape="cancelEdit">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">دكاترة مادة {{ $editingCourse->name }} <small class="text-muted">({{ $term?->label() }})</small></h5>
                        <button type="button" class="btn-close" wire:click="cancelEdit"></button>
                    </div>
                    <div class="modal-body">
                        <input type="text" wire:model.live.debounce.300ms="instructorSearch" class="form-control mb-3" placeholder="ابحث باسم الدكتور...">
                        <div class="border rounded">
                            @forelse($instructors as $instructor)
                                <label class="d-flex align-items-center gap-3 px-3 py-2 border-bottom cursor-pointer" wire:key="pick-instructor-{{ $instructor->id }}">
                                    <input type="checkbox" class="form-check-input mt-0" value="{{ $instructor->id }}" wire:model="editingInstructorIds">
                                    <span class="flex-grow-1">{{ $instructor->displayName() }}</span>
                                    @unless($instructor->is_active)<span class="badge bg-label-secondary">موقوف</span>@endunless
                                </label>
                            @empty
                                <div class="text-center text-muted py-4">
                                    لا يوجد أعضاء هيئة تدريس.
                                    @can('instructors.create')<a href="{{ route('instructors.create') }}">أضف دكتور</a>@endcan
                                </div>
                            @endforelse
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" wire:click="cancelEdit">إلغاء</button>
                        <button type="button" class="btn btn-primary" wire:click="saveAssignment" wire:loading.attr="disabled" wire:target="saveAssignment">حفظ</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
