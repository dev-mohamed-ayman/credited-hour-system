<div>
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="mb-0 fw-bold text-heading">استبيانات المواد</h4>
            <p class="mb-0 text-muted small">الاستبيان المفعّل يظهر لكل طالب مسجل في المواد المحددة فور دخوله، ولا يستطيع استخدام المنصة قبل الإجابة.</p>
        </div>
        <div class="d-flex gap-2">
            <select wire:model.live="termKey" class="form-select w-auto">
                @foreach($terms as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
            </select>
            @can('surveys.create')
                <a href="{{ route('surveys.create') }}" class="btn btn-primary text-nowrap"><i class="ti tabler-plus me-1"></i> استبيان جديد</a>
            @endcan
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr><th>الاستبيان</th><th class="text-center">الأسئلة</th><th class="text-center">المواد</th><th class="text-center">نسبة الإجابة</th><th class="text-center">مفعّل</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse($surveys as $survey)
                        @php $rate = $expected[$survey->id] > 0 ? min(100, round($survey->responses_count / $expected[$survey->id] * 100)) : 0; @endphp
                        <tr wire:key="survey-{{ $survey->id }}">
                            <td>
                                <div class="fw-medium">{{ $survey->title }}</div>
                                <small class="text-muted">
                                    @if($survey->starts_at || $survey->ends_at)
                                        {{ $survey->starts_at?->format('Y-m-d H:i') ?? '—' }} ← {{ $survey->ends_at?->format('Y-m-d H:i') ?? 'مفتوح' }}
                                    @else
                                        بدون موعد محدد
                                    @endif
                                    @if($survey->show_results_to_instructors) · <i class="ti tabler-eye"></i> يراه الدكاترة @endif
                                </small>
                            </td>
                            <td class="text-center">{{ $survey->questions_count }}</td>
                            <td class="text-center">{{ $survey->courses_count }}</td>
                            <td class="text-center" style="min-width: 9rem">
                                <small>{{ $survey->responses_count }} / {{ $expected[$survey->id] }}</small>
                                <div class="progress mt-1" style="height: 6px"><div class="progress-bar bg-success" style="width: {{ $rate }}%"></div></div>
                            </td>
                            <td class="text-center">
                                @can('surveys.edit')
                                    <div class="form-check form-switch d-inline-block mb-0">
                                        <input class="form-check-input" type="checkbox" role="switch" @checked($survey->is_active) wire:click="toggleActive({{ $survey->id }})" wire:loading.attr="disabled">
                                    </div>
                                @else
                                    <span class="badge {{ $survey->is_active ? 'bg-label-success' : 'bg-label-secondary' }}">{{ $survey->is_active ? 'مفعّل' : 'متوقف' }}</span>
                                @endcan
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('surveys.results', $survey) }}" class="btn btn-sm btn-label-primary"><i class="ti tabler-chart-bar"></i> النتائج</a>
                                @can('surveys.edit')
                                    <a href="{{ route('surveys.edit', $survey) }}" class="btn btn-sm btn-icon btn-text-secondary rounded-pill" title="تعديل"><i class="ti tabler-edit"></i></a>
                                @endcan
                                @can('surveys.delete')
                                    <button class="btn btn-sm btn-icon btn-text-danger rounded-pill" title="حذف" onclick="confirmAction('حذف الاستبيان', 'سيتم حذف الاستبيان ونتائجه.', () => @this.call('delete', {{ $survey->id }}))"><i class="ti tabler-trash"></i></button>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-6"><i class="ti tabler-clipboard-text d-block mb-2" style="font-size: 2.5rem"></i>لا توجد استبيانات في هذا الترم</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
