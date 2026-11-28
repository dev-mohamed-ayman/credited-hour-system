<div>
    <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="mb-0 fw-bold text-heading">الأدوار</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb breadcrumb-style1 mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">الرئيسية</a></li>
                    <li class="breadcrumb-item active">الأدوار</li>
                </ol>
            </nav>
        </div>
        @can('roles.create')
            <div>
                <a href="{{ route('roles.create') }}" class="btn btn-primary">
                    <i class="ti tabler-plus me-1"></i> إضافة دور جديد
                </a>
            </div>
        @endcan
    </div>

    <div class="card">
        <div class="card-header border-bottom d-flex align-items-center justify-content-between gap-3">
            <small class="text-muted">الدور مجموعة صلاحيات جاهزة (مثلاً: محاسب، شئون طلاب). خصص الدور للمستخدم وكل صلاحياته هتتطبق عليه.</small>
            <div class="input-group input-group-merge" style="max-width: 300px;">
                <span class="input-group-text"><i class="ti tabler-search"></i></span>
                <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="بحث باسم الدور...">
            </div>
        </div>

        <div class="table-responsive text-nowrap">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>الدور</th>
                        <th>عدد الصلاحيات</th>
                        <th>عدد المستخدمين</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse ($roles as $role)
                        <tr wire:key="role-{{ $role->id }}">
                            <td class="fw-medium">{{ $role->name }}</td>
                            <td><span class="badge bg-label-primary">{{ $role->permissions_count }} صلاحية</span></td>
                            <td><span class="badge bg-label-secondary">{{ $role->users_count }} مستخدم</span></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @can('roles.edit')
                                        <a href="{{ route('roles.edit', $role->id) }}" class="btn btn-sm btn-icon btn-label-primary" title="تعديل">
                                            <i class="ti tabler-edit"></i>
                                        </a>
                                    @endcan
                                    @can('roles.delete')
                                        <button type="button" class="btn btn-sm btn-icon btn-label-danger" title="حذف"
                                            onclick="confirmAction('حذف الدور', 'هل أنت متأكد من حذف هذا الدور؟', () => @this.call('delete', {{ $role->id }}))">
                                            <i class="ti tabler-trash"></i>
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-5">
                                <div class="text-muted mb-2"><i class="ti tabler-shield fs-1"></i></div>
                                <h5>لا توجد أدوار</h5>
                                <p class="text-muted mb-0">ابدأ بإنشاء دور وحدد صلاحياته.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
