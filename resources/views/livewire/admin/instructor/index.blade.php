<div>

    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="mb-0 fw-bold text-heading">أعضاء هيئة التدريس</h4>
            <p class="mb-0 text-muted small">حسابات الدكاترة على المنصة التعليمية وربطهم بموادهم {{ $term ? '— '.$term->label() : '' }}</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @can('instructors.assign_courses')
                <a href="{{ route('instructors.assignments') }}" class="btn btn-label-primary">
                    <i class="ti tabler-arrows-shuffle me-1"></i> توزيع المواد
                </a>
            @endcan
            @can('instructors.create')
                <a href="{{ route('instructors.create') }}" class="btn btn-primary">
                    <i class="ti tabler-plus me-1"></i> إضافة دكتور
                </a>
            @endcan
        </div>
    </div>

    <div class="card">
        <div class="card-header border-bottom">
            <div class="row g-2 align-items-center">
                <div class="col-md-6">
                    <div class="input-group input-group-merge">
                        <span class="input-group-text"><i class="ti tabler-search"></i></span>
                        <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="بحث بالاسم أو اسم المستخدم أو البريد...">
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <select wire:model.live="filterStatus" class="form-select">
                        <option value="">كل الحالات</option>
                        <option value="1">نشط</option>
                        <option value="0">موقوف</option>
                    </select>
                </div>
                @if($search || $filterStatus !== '')
                    <div class="col-6 col-md-3">
                        <button wire:click="resetFilters" class="btn btn-label-secondary w-100"><i class="ti tabler-refresh me-1"></i> إعادة تعيين</button>
                    </div>
                @endif
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                <tr>
                    <th>الاسم</th>
                    <th>اسم المستخدم</th>
                    <th>مواد الترم الحالي</th>
                    <th>آخر دخول</th>
                    <th class="text-center">الحالة</th>
                    <th class="text-center">الإجراءات</th>
                </tr>
                </thead>
                <tbody>
                @forelse($instructors as $instructor)
                    <tr wire:key="instructor-{{ $instructor->id }}">
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar avatar-sm"><span class="avatar-initial rounded-circle bg-label-primary">{{ mb_substr($instructor->name, 0, 1) }}</span></div>
                                <div>
                                    <div class="fw-medium text-heading">{{ $instructor->displayName() }}</div>
                                    <small class="text-muted">{{ $instructor->title?->label() }}{{ $instructor->email ? ' · '.$instructor->email : '' }}</small>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge bg-label-info">{{ $instructor->username }}</span></td>
                        <td>
                            <div class="d-flex flex-wrap gap-1" style="max-width: 320px">
                                @forelse($currentCourses->get($instructor->id, collect()) as $assignment)
                                    <span class="badge bg-label-primary" title="{{ $assignment->course?->name }}">{{ $assignment->course?->code }}</span>
                                @empty
                                    <span class="text-muted small">لا توجد مواد</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="small text-muted text-nowrap">{{ $instructor->last_login_at?->diffForHumans() ?? 'لم يسجل دخول' }}</td>
                        <td class="text-center">
                            @can('instructors.edit')
                                <div class="form-check form-switch d-inline-block mb-0">
                                    <input class="form-check-input" type="checkbox" role="switch" @checked($instructor->is_active)
                                           wire:click="toggleActive({{ $instructor->id }})" wire:loading.attr="disabled">
                                </div>
                            @else
                                <span class="badge {{ $instructor->is_active ? 'bg-label-success' : 'bg-label-secondary' }}">{{ $instructor->is_active ? 'نشط' : 'موقوف' }}</span>
                            @endcan
                        </td>
                        <td class="text-center text-nowrap">
                            @can('instructors.edit')
                                <a href="{{ route('instructors.edit', $instructor) }}" class="btn btn-sm btn-icon btn-text-secondary rounded-pill" title="تعديل"><i class="ti tabler-edit"></i></a>
                            @endcan
                            @can('instructors.delete')
                                <button type="button" class="btn btn-sm btn-icon btn-text-danger rounded-pill" title="حذف"
                                        onclick="confirmAction('حذف عضو هيئة التدريس', 'سيتم حذف الحساب وإيقاف دخوله للمنصة. هل أنت متأكد؟', () => @this.call('delete', {{ $instructor->id }}), true)">
                                    <i class="ti tabler-trash"></i>
                                </button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-6 text-muted">
                            <i class="ti tabler-school d-block mb-2" style="font-size: 2.5rem"></i>
                            لا يوجد أعضاء هيئة تدريس بعد
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($instructors->hasPages())
            <div class="card-footer">{{ $instructors->links() }}</div>
        @endif
    </div>
</div>
