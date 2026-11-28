<div>
    <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="mb-0 fw-bold text-heading">إدارة المستخدمين والصلاحيات</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb breadcrumb-style1 mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">الرئيسية</a></li>
                    <li class="breadcrumb-item active">المستخدمين</li>
                </ol>
            </nav>
        </div>
        @can('users.create')
            <div>
                <a href="{{ route('users.create') }}" class="btn btn-primary">
                    <i class="ti tabler-plus me-1"></i> إضافة مستخدم جديد
                </a>
            </div>
        @endcan
    </div>

    <div class="card">
        <div class="card-header border-bottom d-flex flex-column flex-md-row align-items-md-center justify-content-md-between gap-3">
            <div class="d-flex align-items-center gap-2">
                <select wire:model.live="perPage" class="form-select form-select-sm w-auto">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
                <span class="text-muted small">صفحة</span>
            </div>
            <div class="d-flex align-items-center gap-2 flex-grow-1 justify-content-md-end">
                <select wire:model.live="role_id" class="form-select form-select-sm w-auto">
                    <option value="">كل الأدوار</option>
                    @foreach($this->roles as $role)
                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                    @endforeach
                </select>
                <div class="input-group input-group-merge" style="max-width: 300px;">
                    <span class="input-group-text"><i class="ti tabler-search"></i></span>
                    <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="بحث باسم المستخدم أو البريد...">
                </div>
                @if($search || $role_id)
                    <button wire:click="resetFilters" class="btn btn-sm btn-label-secondary text-nowrap">
                        <i class="ti tabler-refresh me-1"></i> إعادة تعيين
                    </button>
                @endif
            </div>
        </div>

        <div class="table-responsive text-nowrap">
            <table class="table table-hover">
                <thead>
                    <tr>
                        @foreach (config('permissions.users.columns') as $column => $label)
                            @continue(! in_array($column, $visibleColumns, true))
                            @if (in_array($column, ['name', 'email', 'created_at'], true))
                                <th wire:click="sortBy('{{ $column }}')" style="cursor: pointer;">
                                    {{ $label }}
                                    @if ($sortField === $column)
                                        <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                    @endif
                                </th>
                            @else
                                <th>{{ $label }}</th>
                            @endif
                        @endforeach
                        @canany(['users.edit', 'users.delete'])
                            <th>الإجراءات</th>
                        @endcanany
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse ($users as $user)
                        <tr wire:key="user-{{ $user->id }}">
                            @if (in_array('name', $visibleColumns, true))
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar avatar-sm me-2">
                                            <span class="avatar-initial rounded-circle bg-label-primary">
                                                {{ mb_substr($user->name, 0, 2) }}
                                            </span>
                                        </div>
                                        <span class="fw-medium">{{ $user->name }}</span>
                                    </div>
                                </td>
                            @endif
                            @if (in_array('email', $visibleColumns, true))
                                <td>{{ $user->email }}</td>
                            @endif
                            @if (in_array('type', $visibleColumns, true))
                                <td>
                                    @if (auth()->user()->is_super_admin)
                                        <div class="form-check form-switch d-inline-block">
                                            <input class="form-check-input cursor-pointer" type="checkbox"
                                                   wire:click="toggleBoolean({{ $user->id }}, 'is_super_admin')"
                                                   wire:loading.attr="disabled"
                                                   wire:target="toggleBoolean({{ $user->id }}, 'is_super_admin')"
                                                   @checked($user->is_super_admin)>
                                            <label class="form-check-label small text-muted">
                                                {{ $user->is_super_admin ? 'مدير النظام (Super Admin)' : 'مستخدم مخصص' }}
                                            </label>
                                        </div>
                                    @else
                                        <span @class(['badge', 'bg-label-danger' => $user->is_super_admin, 'bg-label-secondary' => ! $user->is_super_admin])>
                                            {{ $user->is_super_admin ? 'مدير النظام (Super Admin)' : 'مستخدم مخصص' }}
                                        </span>
                                    @endif
                                </td>
                            @endif
                            @if (in_array('roles', $visibleColumns, true))
                                <td>
                                    @forelse ($user->roles as $role)
                                        <span class="badge bg-label-info">{{ $role->name }}</span>
                                    @empty
                                        <span class="text-muted">—</span>
                                    @endforelse
                                </td>
                            @endif
                            @if (in_array('permissions_count', $visibleColumns, true))
                                <td>
                                    @if ($user->is_super_admin)
                                        <span class="text-muted">جميع الصلاحيات</span>
                                    @else
                                        <span class="badge bg-label-secondary">{{ $user->permissions_count }} صلاحية</span>
                                    @endif
                                </td>
                            @endif
                            @if (in_array('created_at', $visibleColumns, true))
                                <td>{{ $user->created_at->format('Y-m-d') }}</td>
                            @endif
                            @canany(['users.edit', 'users.delete'])
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        @can('users.edit')
                                            <a href="{{ route('users.edit', $user->id) }}" class="btn btn-sm btn-icon btn-label-primary" title="تعديل">
                                                <i class="ti tabler-edit"></i>
                                            </a>
                                        @endcan

                                        @can('users.delete')
                                            @if ($user->id !== auth()->id())
                                                <button type="button" class="btn btn-sm btn-icon btn-label-danger"
                                                    onclick="confirmAction('حذف المستخدم', 'هل أنت متأكد من حذف هذا المستخدم؟ لا يمكن التراجع عن هذا الإجراء.', () => @this.call('delete', {{ $user->id }}))"
                                                    title="حذف">
                                                    <i class="ti tabler-trash"></i>
                                                </button>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            @endcanany
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($visibleColumns) + 1 }}" class="text-center py-5">
                                <div class="text-muted mb-2">
                                    <i class="ti tabler-users fs-1"></i>
                                </div>
                                <h5>لا يوجد مستخدمين</h5>
                                <p class="text-muted mb-0">لم يتم العثور على أي مستخدمين يطابقون معايير البحث.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="card-footer border-top d-flex justify-content-center">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>
