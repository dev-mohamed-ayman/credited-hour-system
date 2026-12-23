@extends('admin.layouts.app')
@section('title', 'السنوات الدراسية')
@section('content')
    @if($currentYear)
        <div class="alert alert-primary d-flex align-items-center mb-4" role="alert">
            <i class="ti tabler-calendar-check me-2 fs-4"></i>
            <div>
                السنة الدراسية الحالية: <strong>{{ $currentYear->year }}</strong>
                — الترم الشغال: <strong>{{ $currentYear->getCurrentSemester()->label() }}</strong>
                ({{ $currentYear->getSemesterStatus($currentYear->getCurrentSemester())->label() }})
            </div>
        </div>
    @else
        <div class="alert alert-warning d-flex align-items-center mb-4" role="alert">
            <i class="ti tabler-alert-triangle me-2 fs-4"></i>
            <div>لا توجد سنة دراسية مفعّلة حالياً، فعّل ترم من إعدادات السنوات.</div>
        </div>
    @endif

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">قائمة السنوات الدراسية</h5>
            <div class="d-flex gap-2">
                <a class="btn btn-label-primary waves-effect waves-light" href="{{ route('year-settings.index') }}">
                    <i class="fa-solid fa-gear me-1"></i> إعدادات السنوات
                </a>
                <a class="btn btn-primary waves-effect waves-light" href="{{ route('years.create') }}">
                    <i class="fa-solid fa-plus me-1"></i> إضافة سنة
                </a>
            </div>
        </div>

        <div class="table-responsive text-nowrap">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th class="text-center" style="width: 50px;">#</th>
                        <th>السنة الدراسية</th>
                        <th>الترم الحالي</th>
                        <th>إرشاد الأكاديمي</th>
                        <th class="text-center">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse($years as $year)
                        <tr @class(['table-primary' => $currentYear?->is($year)])>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td>
                                <span class="fw-bold text-primary">{{ $year->year }}</span>
                                @if($currentYear?->is($year))
                                    <span class="badge bg-label-success ms-1">الحالية</span>
                                @endif
                            </td>
                            <td>
                                @if($year->getCurrentSemester())
                                    <span class="badge bg-primary">{{ $year->getCurrentSemester()->label() }} - {{ $year->getSemesterStatus($year->getCurrentSemester())->label() }}</span>
                                @else
                                    <span class="badge bg-secondary">لا يوجد</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $year->academic_advising_status->value == 'open' ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $year->academic_advising_status->label() }}
                                </span>
                            </td>
                            <td class="text-center">
                                <a class="btn btn-sm btn-info" href="{{ route('year-settings.index') }}">
                                    <i class="fa-solid fa-sliders"></i>
                                </a>
                                <a class="btn btn-sm btn-success" href="{{ route('years.edit', $year->id) }}">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal"
                                    data-bs-target="#deleteModal{{ $year->id }}">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <!-- Modal Delete -->
                        <div class="modal fade" id="deleteModal{{ $year->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">تأكيد الحذف</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"
                                            aria-label="Close"></button>
                                    </div>
                                    <form action="{{ route('years.destroy', $year->id) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <div class="modal-body">
                                            <div class="text-center mb-3">
                                                <i class="fa-solid fa-triangle-exclamation text-warning fs-1"></i>
                                            </div>
                                            <div class="text-center">
                                                <p>هل أنت متأكد من حذف السنة: <br>
                                                    <strong class="text-danger">{{ $year->year }}</strong>؟
                                                </p>
                                                <small class="text-muted">هذا الإجراء لا يمكن التراجع عنه.</small>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">
                                                إلغاء
                                            </button>
                                            <button type="submit" class="btn btn-danger">تأكيد الحذف</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <div class="text-muted">لا توجد سنوات دراسية مضافة حالياً</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
