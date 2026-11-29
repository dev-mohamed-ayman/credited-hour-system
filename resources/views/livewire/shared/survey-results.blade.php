{{-- @param array $results from SurveyService::results() --}}
@php $rate = $results['expected'] > 0 ? min(100, round($results['responses'] / $results['expected'] * 100)) : 0; @endphp
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4"><div class="card h-100"><div class="card-body"><small class="text-muted d-block">عدد الإجابات</small><strong class="fs-4">{{ $results['responses'] }}</strong></div></div></div>
    <div class="col-6 col-md-4"><div class="card h-100"><div class="card-body"><small class="text-muted d-block">المطلوب</small><strong class="fs-4">{{ $results['expected'] }}</strong></div></div></div>
    <div class="col-12 col-md-4"><div class="card h-100"><div class="card-body"><small class="text-muted d-block">نسبة الإجابة</small><strong class="fs-4">{{ $rate }}%</strong><div class="progress mt-2" style="height: 6px"><div class="progress-bar bg-success" style="width: {{ $rate }}%"></div></div></div></div></div>
</div>

@if($results['responses'] === 0)
    <div class="card"><div class="card-body text-center text-muted py-5"><i class="ti tabler-chart-bar-off d-block mb-2" style="font-size: 2.5rem"></i>لا توجد إجابات بعد</div></div>
@else
    @foreach($results['questions'] as $entry)
        @php $question = $entry['question']; @endphp
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between gap-2 mb-3">
                    <h6 class="fw-bold mb-0">{{ $loop->iteration }}. {{ $question->body }}</h6>
                    <small class="text-muted text-nowrap">{{ $entry['answered'] }} إجابة</small>
                </div>

                @if($question->type === \App\Enums\SurveyQuestionType::RATING)
                    <div class="row align-items-center g-3">
                        <div class="col-md-3 text-center">
                            <div class="display-6 fw-bold" style="color: #daa520">{{ $entry['average'] ?? '—' }}</div>
                            <div style="color: #daa520">
                                @for($star = 1; $star <= 5; $star++)
                                    <i class="ti {{ ($entry['average'] ?? 0) >= $star - 0.25 ? 'tabler-star-filled' : 'tabler-star' }}"></i>
                                @endfor
                            </div>
                            <small class="text-muted">من 5</small>
                        </div>
                        <div class="col-md-9">
                            @foreach(array_reverse($entry['distribution'], true) as $star => $count)
                                @php $percent = $entry['answered'] > 0 ? round($count / $entry['answered'] * 100) : 0; @endphp
                                <div class="d-flex align-items-center gap-2 mb-1 small">
                                    <span class="text-nowrap" style="width: 2.5rem">{{ $star }} <i class="ti tabler-star-filled" style="color: #daa520"></i></span>
                                    <div class="progress flex-grow-1" style="height: 8px"><div class="progress-bar" style="width: {{ $percent }}%; background: #144935"></div></div>
                                    <span class="text-muted text-nowrap" style="width: 4.5rem">{{ $count }} ({{ $percent }}%)</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @elseif($question->type === \App\Enums\SurveyQuestionType::CHOICE)
                    @foreach($entry['choices'] as $choice)
                        @php $percent = $entry['answered'] > 0 ? round($choice['count'] / $entry['answered'] * 100) : 0; @endphp
                        <div class="mb-2">
                            <div class="d-flex justify-content-between small mb-1"><span>{{ $choice['label'] }}</span><span class="text-muted">{{ $choice['count'] }} ({{ $percent }}%)</span></div>
                            <div class="progress" style="height: 8px"><div class="progress-bar" style="width: {{ $percent }}%; background: #144935"></div></div>
                        </div>
                    @endforeach
                @else
                    @if(empty($entry['texts']))
                        <p class="text-muted small mb-0">لا توجد تعليقات</p>
                    @else
                        <div class="d-grid gap-2 overflow-auto" style="max-height: 22rem">
                            @foreach($entry['texts'] as $text)
                                <div class="border rounded-3 px-3 py-2 small bg-lighter" style="white-space: pre-line">{{ $text }}</div>
                            @endforeach
                        </div>
                    @endif
                @endif
            </div>
        </div>
    @endforeach
@endif
