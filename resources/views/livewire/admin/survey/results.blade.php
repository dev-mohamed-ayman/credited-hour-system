<div>
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="mb-0 fw-bold text-heading">نتائج: {{ $survey->title }}</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb breadcrumb-style1 mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('surveys.index') }}">استبيانات المواد</a></li>
                    <li class="breadcrumb-item active">النتائج</li>
                </ol>
            </nav>
        </div>
        <select class="form-select w-auto" wire:model.live="courseFilter">
            <option value="">كل المواد</option>
            @foreach($survey->courses as $course)<option value="{{ $course->id }}">{{ $course->code }} — {{ $course->name }}</option>@endforeach
        </select>
    </div>

    @unless($selectedCourse)
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0">نسبة الإجابة لكل مادة</h6></div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <tbody>
                        @foreach($perCourse as $row)
                            @php $rate = $row['expected'] > 0 ? min(100, round($row['responses'] / $row['expected'] * 100)) : 0; @endphp
                            <tr>
                                <td><span class="badge bg-label-primary">{{ $row['course']->code }}</span> {{ $row['course']->name }}</td>
                                <td style="width: 40%"><div class="progress" style="height: 6px"><div class="progress-bar bg-success" style="width: {{ $rate }}%"></div></div></td>
                                <td class="text-nowrap small text-muted">{{ $row['responses'] }} / {{ $row['expected'] }}</td>
                                <td class="text-end"><button class="btn btn-sm btn-link" wire:click="$set('courseFilter', '{{ $row['course']->id }}')">التفاصيل</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endunless

    <div wire:loading.class="opacity-50" wire:target="courseFilter">
        @include('livewire.shared.survey-results', ['results' => $results])
    </div>
</div>
