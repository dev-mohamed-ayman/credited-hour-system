@extends('admin.layouts.app')
@section('title', 'تعديل فرقة دراسية')
@section('content')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">تعديل الفرقة الدراسية: {{ $level->name }}</h5>
        </div>
        <form action="{{ route('levels.update', $level->id) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card-body">
                <div class="form-group mb-4">
                    <label for="name" class="form-label">اسم الفرقة الدراسية</label>
                    <input type="text" name="name" id="name" value="{{ old('name', $level->name) }}"
                           class="form-control @error('name') is-invalid @enderror" placeholder="مثال: الفرقة الأولى">
                    @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input @error('military_required_for_males') is-invalid @enderror"
                                   type="checkbox" name="military_required_for_males" id="military_required_for_males"
                                   {{ old('military_required_for_males', $level->military_required_for_males) ? 'checked' : '' }}>
                            <label class="form-check-label" for="military_required_for_males">
                                التربية العسكرية مطلوبة للذكور في هذه الفرقة
                            </label>
                            @error('military_required_for_males')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input @error('military_required_for_females') is-invalid @enderror"
                                   type="checkbox" name="military_required_for_females" id="military_required_for_females"
                                   {{ old('military_required_for_females', $level->military_required_for_females) ? 'checked' : '' }}>
                            <label class="form-check-label" for="military_required_for_females">
                                التربية العسكرية مطلوبة للإناث في هذه الفرقة
                            </label>
                            @error('military_required_for_females')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="form-check form-switch mb-4">
                    <input class="form-check-input" type="checkbox" name="students_can_change_photo" id="students_can_change_photo"
                           {{ old('students_can_change_photo', $level->students_can_change_photo) ? 'checked' : '' }}>
                    <label class="form-check-label" for="students_can_change_photo">
                        السماح لطلاب هذه الفرقة بتغيير صورة الملف الشخصي من منصة الطالب
                    </label>
                </div>

                <div class="form-group">
                    <label class="form-label d-block">تعديل الشعب المرتبطة</label>
                    <div class="row g-3">
                        @php
                            $selectedDepartments = $level->departments->pluck('id')->toArray();
                        @endphp
                        @foreach($departments as $department)
                            <div class="col-md-4">
                                <div class="form-check custom-option custom-option-basic">
                                    <label class="form-check-label custom-option-content" for="department_{{ $department->id }}">
                                        <input class="form-check-input" type="checkbox" name="department_ids[]"
                                               value="{{ $department->id }}" id="department_{{ $department->id }}"
                                               {{ is_array(old('department_ids', $selectedDepartments)) && in_array($department->id, old('department_ids', $selectedDepartments)) ? 'checked' : '' }}>
                                        <span class="custom-option-header">
                                            <span class="h6 mb-0">{{ $department->name }}</span>
                                        </span>
                                        <span class="custom-option-body">
                                            <small class="text-muted">{{ $department->specialization->name }}</small>
                                        </span>
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @error('department_ids')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">تحديث</button>
                <a href="{{ route('levels.index') }}" class="btn btn-label-secondary">إلغاء</a>
            </div>
        </form>
    </div>
@endsection
