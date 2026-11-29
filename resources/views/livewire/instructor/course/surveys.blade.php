<div>
    @include('livewire.instructor.partials.course-header')

    @if($surveys->isEmpty())
        <div class="pf-card">
            <div class="pf-empty">
                <div class="pf-empty__icon"><i class="ti tabler-clipboard-text"></i></div>
                <h3>لا توجد نتائج استبيانات متاحة</h3>
                <p>عندما تتيح الإدارة نتائج استبيان تقييم المادة ستظهر هنا كإحصائيات مجمّعة (بدون أسماء الطلاب).</p>
            </div>
        </div>
    @else
        @if($surveys->count() > 1)
            <select class="form-select mb-3" style="max-width: 24rem" wire:model.live="selected">
                @foreach($surveys as $option)<option value="{{ $option->id }}">{{ $option->title }}</option>@endforeach
            </select>
        @endif
        <h2 class="pf-section-title"><i class="ti tabler-clipboard-text"></i> {{ $survey->title }}</h2>
        <p class="small text-muted"><i class="ti tabler-shield-lock"></i> النتائج مجمّعة ومجهولة الهوية.</p>
        @include('livewire.shared.survey-results', ['results' => $results])
    @endif
</div>
