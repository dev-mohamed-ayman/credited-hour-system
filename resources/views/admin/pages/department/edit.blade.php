@extends('admin.layouts.app')
@section('title', 'تعديل شعبة')
@section('content')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">تعديل الشعبة: {{ $department->name }}</h5>
        </div>
        <form action="{{ route('departments.update', $department->id) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card-body">
                <div class="form-group mb-3">
                    <label for="specialization_id" class="form-label">التخصص</label>
                    <select name="specialization_id" id="specialization_id" class="form-select @error('specialization_id') is-invalid @enderror">
                        <option value="">اختر التخصص</option>
                        @foreach($specializations as $specialization)
                            <option value="{{ $specialization->id }}" {{ old('specialization_id', $department->specialization_id) == $specialization->id ? 'selected' : '' }}>
                                {{ $specialization->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('specialization_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="form-group mb-3">
                    <label for="name" class="form-label">اسم الشعبة</label>
                    <input type="text" name="name" id="name" value="{{ old('name', $department->name) }}"
                           class="form-control @error('name') is-invalid @enderror" placeholder="أدخل اسم الشعبة">
                    @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">تحديث</button>
                <a href="{{ route('departments.index') }}" class="btn btn-label-secondary">إلغاء</a>
            </div>
        </form>
    </div>
@endsection
