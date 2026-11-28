<div>
    <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="mb-0 fw-bold text-heading">{{ $isEdit ? 'تعديل بيانات المستخدم والصلاحيات' : 'إضافة مستخدم جديد' }}</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb breadcrumb-style1 mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">الرئيسية</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('users.index') }}">المستخدمين</a></li>
                    <li class="breadcrumb-item active">{{ $isEdit ? 'تعديل مستخدم' : 'إضافة مستخدم' }}</li>
                </ol>
            </nav>
        </div>
        <div>
            <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">
                <i class="ti tabler-arrow-right me-1"></i> العودة للقائمة
            </a>
        </div>
    </div>

    <form wire:submit="save">
        <div class="row g-4">
            <!-- User Basic Details Card -->
            <div class="col-12">
                <div class="card">
                    <div class="card-header border-bottom">
                        <h5 class="card-title mb-0">بيانات المستخدم الأساسية</h5>
                    </div>
                    <div class="card-body pt-4">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="user-name" class="form-label">الاسم الكامل</label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="ti tabler-user"></i></span>
                                    <input type="text" id="user-name" wire:model="name" class="form-control @error('name') is-invalid @enderror" placeholder="أدخل اسم المستخدم...">
                                </div>
                                @error('name') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-4">
                                <label for="user-email" class="form-label">البريد الإلكتروني</label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="ti tabler-mail"></i></span>
                                    <input type="email" id="user-email" wire:model="email" class="form-control @error('email') is-invalid @enderror" placeholder="example@domain.com">
                                </div>
                                @error('email') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-4">
                                <label for="user-password" class="form-label">كلمة المرور {{ $isEdit ? '(اتركه فارغاً للاحتفاظ بالقديمة)' : '' }}</label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="ti tabler-lock"></i></span>
                                    <input type="password" id="user-password" wire:model="password" class="form-control @error('password') is-invalid @enderror" placeholder="········">
                                </div>
                                @error('password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>

                            @if (auth()->user()->is_super_admin)
                                <div class="col-12 mt-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="user-super-admin" wire:model.live="is_super_admin">
                                        <label class="form-check-label fw-medium text-danger" for="user-super-admin">
                                            تعيين كمدير نظام (Super Admin) - يمتلك صلاحية كاملة على كل شيء
                                        </label>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            @unless ($is_super_admin)
                <!-- Roles Card -->
                <div class="col-12">
                    <div class="card">
                        <div class="card-header border-bottom d-flex align-items-center justify-content-between">
                            <div>
                                <h5 class="card-title mb-0">الأدوار</h5>
                                <small class="text-muted">المستخدم يأخذ كل صلاحيات الأدوار المختارة، وتقدر تضيف له صلاحيات زيادة من المصفوفة تحت.</small>
                            </div>
                            @can('roles.view')
                                <a href="{{ route('roles.index') }}" class="btn btn-sm btn-label-primary" target="_blank">
                                    <i class="ti tabler-shield me-1"></i> إدارة الأدوار
                                </a>
                            @endcan
                        </div>
                        <div class="card-body pt-4">
                            @if ($roles->isEmpty())
                                <p class="text-muted mb-0">لا توجد أدوار بعد. يمكنك إنشاء أدوار من صفحة إدارة الأدوار أو منح الصلاحيات مباشرة.</p>
                            @else
                                <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
                                    @foreach ($roles as $role)
                                        <div class="col" wire:key="role-{{ $role->id }}">
                                            <div class="form-check custom-option custom-option-basic h-100">
                                                <label class="form-check-label custom-option-content" for="role-{{ $role->id }}">
                                                    <input class="form-check-input" type="checkbox" value="{{ $role->id }}" id="role-{{ $role->id }}" wire:model.live="selectedRoles">
                                                    <span class="custom-option-header">
                                                        <span class="fw-medium">{{ $role->name }}</span>
                                                        <span class="badge bg-label-secondary">{{ $role->permissions_count }} صلاحية</span>
                                                    </span>
                                                </label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            @error('selectedRoles.*') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            @endunless

            <!-- Permissions Matrix Card -->
            <div class="col-12">
                <div class="card">
                    <div class="card-header border-bottom d-flex flex-column flex-md-row align-items-md-center justify-content-md-between gap-3">
                        <div>
                            <h5 class="card-title mb-0">صلاحيات إضافية للمستخدم</h5>
                            @unless ($is_super_admin)
                                <small class="text-muted">الصلاحيات المعلّمة "من الدور" جاية من الأدوار المختارة. الباقي بيتمنح للمستخدم ده بس.</small>
                            @endunless
                        </div>

                        <div class="d-flex align-items-center gap-3">
                            @if ($otherUsers->isNotEmpty() && ! $is_super_admin)
                                <div class="d-flex align-items-center gap-2">
                                    <label for="copy-select" class="text-nowrap small mb-0">نسخ من:</label>
                                    <select id="copy-select" class="form-select form-select-sm" style="min-width: 200px;"
                                            x-on:change="
                                                if ($event.target.value) {
                                                    const value = $event.target.value;
                                                    confirmAction(
                                                        'نسخ الصلاحيات',
                                                        'هل أنت متأكد من نسخ أدوار وصلاحيات المستخدم المختار؟ سيؤدي ذلك لاستبدال الاختيارات الحالية.',
                                                        () => { $wire.set('selectedUserIdToCopyFrom', value); },
                                                        false
                                                    );
                                                    $event.target.value = '';
                                                }
                                            ">
                                        <option value="">اختر مستخدم للنسخ منه...</option>
                                        @foreach ($otherUsers as $ou)
                                            <option value="{{ $ou->id }}">{{ $ou->name }} ({{ $ou->email }})</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            @unless ($is_super_admin)
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-primary" wire:click="toggleAllPermissions(true)">تحديد الكل</button>
                                    <button type="button" class="btn btn-outline-secondary" wire:click="toggleAllPermissions(false)">إلغاء التحديد</button>
                                </div>
                            @endunless
                        </div>
                    </div>

                    <div class="card-body pt-4">
                        @if ($is_super_admin)
                            <div class="alert alert-warning d-flex align-items-center mb-0" role="alert">
                                <i class="ti tabler-alert-triangle me-2 fs-4"></i>
                                <div>
                                    <strong>تنبيه:</strong> هذا المستخدم معين كمدير نظام (Super Admin)، لذلك يمتلك كافة الصلاحيات المتاحة في النظام بشكل تلقائي ومباشر. لا حاجة لتعديل صلاحياته الفردية.
                                </div>
                            </div>
                        @else
                            @include('partials.permissions.matrix', [
                                'menus' => $menus,
                                'selectedPermissions' => $selectedPermissions,
                                'inheritedPermissions' => $inheritedPermissions,
                            ])
                        @endif
                    </div>

                    <div class="card-footer border-top d-flex align-items-center justify-content-end gap-2">
                        <a href="{{ route('users.index') }}" class="btn btn-label-secondary">إلغاء</a>
                        <button type="submit" class="btn btn-primary">حفظ البيانات</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
