<div>
    <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="mb-0 fw-bold text-heading">{{ $isEdit ? 'تعديل الدور' : 'إضافة دور جديد' }}</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb breadcrumb-style1 mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">الرئيسية</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('roles.index') }}">الأدوار</a></li>
                    <li class="breadcrumb-item active">{{ $isEdit ? 'تعديل دور' : 'إضافة دور' }}</li>
                </ol>
            </nav>
        </div>
        <div>
            <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary">
                <i class="ti tabler-arrow-right me-1"></i> العودة للقائمة
            </a>
        </div>
    </div>

    <form wire:submit="save">
        <div class="row g-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body pt-4">
                        <label for="role-name" class="form-label">اسم الدور</label>
                        <div class="input-group input-group-merge" style="max-width: 480px;">
                            <span class="input-group-text"><i class="ti tabler-shield"></i></span>
                            <input type="text" id="role-name" wire:model="name" class="form-control @error('name') is-invalid @enderror" placeholder="مثال: محاسب، شئون طلاب...">
                        </div>
                        @error('name') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card">
                    <div class="card-header border-bottom d-flex align-items-center justify-content-between gap-3">
                        <h5 class="card-title mb-0">صلاحيات الدور</h5>
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-primary" wire:click="toggleAllPermissions(true)">تحديد الكل</button>
                            <button type="button" class="btn btn-outline-secondary" wire:click="toggleAllPermissions(false)">إلغاء التحديد</button>
                        </div>
                    </div>
                    <div class="card-body pt-4">
                        @include('partials.permissions.matrix', [
                            'menus' => $menus,
                            'selectedPermissions' => $selectedPermissions,
                        ])
                    </div>
                    <div class="card-footer border-top d-flex align-items-center justify-content-end gap-2">
                        <a href="{{ route('roles.index') }}" class="btn btn-label-secondary">إلغاء</a>
                        <button type="submit" class="btn btn-primary">حفظ الدور</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
