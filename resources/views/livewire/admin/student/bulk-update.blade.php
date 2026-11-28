<div>
    <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="mb-0 fw-bold text-heading">تعديل الطلاب بشيت Excel</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb breadcrumb-style1 mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">الرئيسية</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('students.index') }}">الطلاب</a></li>
                    <li class="breadcrumb-item active">تعديل بشيت Excel</li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header border-bottom d-flex align-items-center justify-content-between">
                    <h5 class="card-title mb-0">1. اختر الأعمدة المراد تعديلها</h5>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-label-secondary" wire:click="$set('columns', @js(array_keys($availableColumns)))">تحديد الكل</button>
                        <button type="button" class="btn btn-sm btn-label-secondary" wire:click="$set('columns', [])">إلغاء التحديد</button>
                    </div>
                </div>
                <div class="card-body pt-4">
                    <p class="text-muted small mb-3">
                        عمود <strong>كود الطالب</strong> موجود دائماً في الشيت وهو المستخدم للتعرف على الطالب.
                    </p>
                    <div class="row g-2">
                        @foreach($availableColumns as $key => $label)
                            <div class="col-md-4 col-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="{{ $key }}" id="column-{{ $key }}" wire:model.live="columns">
                                    <label class="form-check-label" for="column-{{ $key }}">{{ $label }}</label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @error('columns') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
                </div>
                <div class="card-footer border-top d-flex align-items-center justify-content-between">
                    <span class="text-muted small">تم اختيار {{ count($columns) }} عمود</span>
                    <button type="button" class="btn btn-primary" wire:click="downloadTemplate" wire:loading.attr="disabled" wire:target="downloadTemplate" @disabled($columns === [])>
                        <i class="ti tabler-file-download me-1"></i> تنزيل الشيت
                    </button>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header border-bottom">
                    <h5 class="card-title mb-0">2. ارفع الشيت بعد ملئه</h5>
                </div>
                <div class="card-body pt-4">
                    <ul class="small text-muted ps-3 mb-4">
                        <li>اكتب كود الطالب وبجانبه القيم الجديدة فقط.</li>
                        <li>الخانة الفارغة تعني «بدون تغيير».</li>
                        <li>الأعمدة ذات القيم المحددة (النوع، الحالة، الجنسية...) تجد قيمها المسموحة في ورقة «القيم المتاحة» داخل الشيت.</li>
                        <li>يتم الحفظ فور الرفع إذا كان الشيت سليماً، وإذا وُجد أي خطأ لا يتم حفظ أي صف.</li>
                    </ul>

                    <label for="bulkSheet" class="form-label fw-bold">ملف الشيت (xlsx أو csv)</label>
                    <input type="file" wire:model="sheet" id="bulkSheet" accept=".xlsx,.csv" class="form-control @error('sheet') is-invalid @enderror">
                    @error('sheet') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div wire:loading wire:target="sheet" class="small text-muted mt-1">جارٍ تحميل الملف...</div>
                </div>
                <div class="card-footer border-top text-end">
                    <button type="button" class="btn btn-success" wire:click="upload" wire:loading.attr="disabled" wire:target="upload,sheet" @disabled(! $sheet)>
                        <span wire:loading.remove wire:target="upload"><i class="ti tabler-upload me-1"></i> رفع وتطبيق التعديلات</span>
                        <span wire:loading wire:target="upload">جارٍ التطبيق...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    @if($summary)
        <div class="alert alert-success d-flex align-items-center mt-4" role="alert">
            <i class="ti tabler-circle-check me-2 fs-4"></i>
            <div>
                تم تطبيق الشيت: <strong>{{ $summary['changed'] }}</strong> طالب تم تعديل بياناتهم من أصل {{ $summary['rows'] }} صف.
                <div class="small">
                    الأعمدة: {{ collect($summary['columns'])->map(fn ($key) => $availableColumns[$key] ?? $key)->implode('، ') }}
                    @if($summary['rows'] > $summary['changed'])
                        — الصفوف الباقية لم يكن بها أي تغيير.
                    @endif
                </div>
            </div>
        </div>
    @endif

    @if($errorsList !== [])
        <div class="card mt-4 border-danger">
            <div class="card-header border-bottom d-flex align-items-center justify-content-between">
                <h5 class="card-title mb-0 text-danger"><i class="ti tabler-alert-triangle me-1"></i> لم يتم حفظ أي تعديل</h5>
                <span class="badge bg-label-danger">{{ count($errorsList) }} خطأ</span>
            </div>
            <div class="table-responsive" style="max-height: 420px">
                <table class="table table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 90px">الصف</th>
                            <th>الخطأ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($errorsList as $error)
                            <tr>
                                <td>{{ $error['row'] }}</td>
                                <td class="text-wrap">{{ $error['message'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
