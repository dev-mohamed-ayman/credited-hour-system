@extends('admin.layouts.app')
@section('title', $title.' — الباتشات')

@section('content')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h4 class="card-title mb-1">{{ $title }}</h4>
                <div class="text-muted small">
                    عدد الطلاب: <strong>{{ $total }}</strong> — مقسمين على <strong>{{ $batches->count() }}</strong> باتش،
                    كل باتش <strong>{{ $size }}</strong> طالب بحد أقصى.
                </div>
            </div>
            <span class="badge bg-label-success fs-6" id="printedCounter">تمت طباعة 0 من {{ $batches->count() }}</span>
        </div>

        <div class="card-body">
            <div class="alert alert-info">
                اطبع كل باتش لوحده. بعد ما تضغط على الباتش بيتفتح في تاب جديدة، وبيتعلم عليه هنا إنه اتطبع.
            </div>

            <div class="row g-3">
                @foreach ($batches as $batch)
                    <div class="col-sm-6 col-md-4 col-xl-3">
                        <form action="{{ $action }}" method="POST" target="_blank" class="print-batch-form">
                            @csrf
                            @foreach ($fields as $field)
                                <input type="hidden" name="{{ $field['name'] }}" value="{{ $field['value'] }}">
                            @endforeach
                            <input type="hidden" name="batch" value="{{ $batch['number'] }}">

                            <button type="submit" class="btn btn-outline-primary w-100 py-3 text-start print-batch-button">
                                <span class="d-flex justify-content-between align-items-center">
                                    <span>
                                        <span class="fw-bold d-block">باتش {{ $batch['number'] }}</span>
                                        <span class="small">الطلاب من {{ $batch['from'] }} إلى {{ $batch['to'] }}</span>
                                    </span>
                                    <i class="ti tabler-printer fs-4 print-batch-icon"></i>
                                </span>
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection

@push('page-scripts')
    <script>
        (function () {
            const forms = document.querySelectorAll('.print-batch-form');
            const counter = document.getElementById('printedCounter');
            let printed = 0;

            forms.forEach(function (form) {
                form.addEventListener('submit', function () {
                    const button = form.querySelector('.print-batch-button');

                    if (!button.classList.contains('btn-success')) {
                        printed++;
                        counter.textContent = 'تمت طباعة ' + printed + ' من ' + forms.length;
                    }

                    button.classList.remove('btn-outline-primary');
                    button.classList.add('btn-success');
                    form.querySelector('.print-batch-icon').className = 'ti tabler-check fs-4 print-batch-icon';
                });
            });
        })();
    </script>
@endpush
