@extends('admin.layouts.app')
@section('title', 'إضافة شعبة')
@section('content')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">إضافة شعبة جديدة</h5>
        </div>
        <form action="{{ route('departments.store') }}" method="POST">
            @csrf
            <div class="card-body">
                <div class="form-group mb-3">
                    <label for="specialization_id" class="form-label">التخصص</label>
                    <select name="specialization_id" id="specialization_id" class="form-select @error('specialization_id') is-invalid @enderror">
                        <option value="">اختر التخصص</option>
                        @foreach($specializations as $specialization)
                            <option value="{{ $specialization->id }}" {{ old('specialization_id') == $specialization->id ? 'selected' : '' }}>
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
                    <input type="text" name="name" id="name" value="{{ old('name') }}"
                           class="form-control @error('name') is-invalid @enderror" placeholder="أدخل اسم الشعبة">
                    @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">حفظ</button>
                <a href="{{ route('departments.index') }}" class="btn btn-label-secondary">إلغاء</a>
            </div>
        </form>
    </div>
@endsection
