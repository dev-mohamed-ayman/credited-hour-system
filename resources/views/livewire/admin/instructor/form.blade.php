<div>
    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="mb-0 fw-bold text-heading">{{ $instructor ? 'تعديل بيانات '.$instructor->displayName() : 'إضافة عضو هيئة تدريس' }}</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb breadcrumb-style1 mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('instructors.index') }}">أعضاء هيئة التدريس</a></li>
                    <li class="breadcrumb-item active">{{ $instructor ? 'تعديل' : 'إضافة' }}</li>
                </ol>
            </nav>
        </div>
    </div>

    <form wire:submit="save">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-header"><h5 class="card-title mb-0">بيانات الحساب</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">الاسم <span class="text-danger">*</span></label>
                            <input type="text" wire:model="name" class="form-control @error('name') is-invalid @enderror" placeholder="الاسم بالكامل">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">الدرجة العلمية <span class="text-danger">*</span></label>
                            <select wire:model="title" class="form-select @error('title') is-invalid @enderror">
                                <option value="">اختر...</option>
                                @foreach($titles as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">اسم المستخدم (للدخول) <span class="text-danger">*</span></label>
                            <input type="text" wire:model="username" dir="ltr" class="form-control text-start @error('username') is-invalid @enderror" placeholder="dr.ahmed">
                            @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">كلمة المرور {!! $instructor ? '<small class="text-muted">(اتركها فارغة للإبقاء على الحالية)</small>' : '<span class="text-danger">*</span>' !!}</label>
                            <input type="text" wire:model="password" dir="ltr" autocomplete="new-password" class="form-control text-start @error('password') is-invalid @enderror">
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label class="form-label">البريد الإلكتروني</label>
                                <input type="email" wire:model="email" dir="ltr" class="form-control text-start @error('email') is-invalid @enderror">
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label">الهاتف</label>
                                <input type="text" wire:model="phone" dir="ltr" class="form-control text-start @error('phone') is-invalid @enderror">
                                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="is_active" wire:model="is_active">
                            <label class="form-check-label" for="is_active">الحساب نشط ويمكنه الدخول للمنصة</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
                        <h5 class="card-title mb-0">المواد التي يدرّسها</h5>
                        <select wire:model.live="termKey" class="form-select form-select-sm w-auto">
                            @foreach($terms as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="card-body">
                        @can('instructors.assign_courses')
                            <div class="input-group input-group-merge mb-3">
                                <span class="input-group-text"><i class="ti tabler-search"></i></span>
                                <input type="text" wire:model.live.debounce.300ms="courseSearch" class="form-control" placeholder="ابحث بكود أو اسم المادة...">
                            </div>
                            <p class="small text-muted mb-2">تم اختيار <strong>{{ count($courseIds) }}</strong> مادة لهذا الترم</p>
                            <div class="border rounded overflow-auto" style="max-height: 420px">
                                @forelse($this->courses as $course)
                                    <label class="d-flex align-items-center gap-3 px-3 py-2 border-bottom cursor-pointer" wire:key="course-option-{{ $course->id }}">
                                        <input type="checkbox" class="form-check-input mt-0" value="{{ $course->id }}" wire:model.live="courseIds">
                                        <span class="badge bg-label-primary">{{ $course->code }}</span>
                                        <span class="flex-grow-1">{{ $course->name }}</span>
                                        <small class="text-muted text-nowrap d-none d-md-inline">{{ $course->specialization?->name }}{{ $course->level ? ' · '.$course->level->name : '' }}</small>
                                    </label>
                                @empty
                                    <div class="text-center text-muted py-5">لا توجد مواد مطابقة</div>
                                @endforelse
                            </div>
                        @else
                            <div class="alert alert-info mb-0">ليس لديك صلاحية توزيع المواد.</div>
                        @endcan
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('instructors.index') }}" class="btn btn-label-secondary">إلغاء</a>
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save"><i class="ti tabler-device-floppy me-1"></i> حفظ</span>
                <span wire:loading wire:target="save"><span class="spinner-border spinner-border-sm me-1"></span> جاري الحفظ...</span>
            </button>
        </div>
    </form>
</div>
