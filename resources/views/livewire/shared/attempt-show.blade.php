<div>
    <a href="{{ $backUrl }}" class="pf-back"><i class="ti tabler-arrow-right"></i> نتائج {{ $exam->title }}</a>

    <div class="pf-card mb-4">
        <div class="pf-card__body d-flex flex-wrap align-items-center gap-3">
            <span class="pf-avatar" style="width: 3rem; height: 3rem; font-size: 1.2rem">{{ mb_substr($attempt->student?->name ?? '?', 0, 1) }}</span>
            <div class="flex-grow-1">
                <h1 class="h5 fw-bold mb-1">{{ $attempt->student?->name ?? 'طالب محذوف' }}</h1>
                <small class="text-muted"><span dir="ltr">{{ $attempt->student?->username }}</span> · {{ $exam->course?->name }} · {{ $exam->title }}</small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <span class="pf-chip pf-chip--success fs-6">{{ formatMark($attempt->score) }} / {{ formatMark($exam->total_marks) }}</span>
                <span class="pf-chip pf-chip--muted">{{ $attempt->correct_count }} / {{ $items->count() }} صحيح</span>
                <span class="pf-chip pf-chip--muted"><i class="ti tabler-clock"></i> {{ $attempt->durationInMinutes() ?? '—' }} دقيقة</span>
                @if($attempt->focus_lost_count)<span class="pf-chip pf-chip--gold"><i class="ti tabler-eye-off"></i> غادر الصفحة {{ $attempt->focus_lost_count }} مرة</span>@endif
                @if($attempt->device_switches)<span class="pf-chip pf-chip--danger"><i class="ti tabler-devices"></i> غيّر الجهاز {{ $attempt->device_switches }} مرة</span>@endif
            </div>
        </div>
        <div class="pf-card__body border-top small text-muted py-2">
            بدأ {{ arDate($attempt->started_at, 'j F g:i:s A') }} · سلّم {{ arDate($attempt->submitted_at, 'j F g:i:s A') }} · {{ $attempt->status->label() }}
            @if($attempt->ip) · IP: <span dir="ltr">{{ $attempt->ip }}</span>@endif
        </div>
    </div>

    @foreach($items as $item)
        <div class="pf-card mb-3">
            <div class="pf-card__body">
                <div class="d-flex gap-2 mb-3">
                    <span class="badge {{ $item->is_correct ? 'bg-success' : ($item->selected_option_id ? 'bg-danger' : 'bg-secondary') }} rounded-pill align-self-start">{{ $loop->iteration }}</span>
                    <p class="fw-bold mb-0" style="white-space: pre-line">{{ $item->body() }}</p>
                </div>
                <div class="d-grid gap-2">
                    @foreach($item->options() as $option)
                        @php($isCorrect = (int) $option['id'] === (int) $item->correct_option_id)
                        @php($isChosen = (int) $option['id'] === (int) $item->selected_option_id)
                        <div class="border rounded-3 px-3 py-2 d-flex align-items-center gap-2 {{ $isCorrect ? 'border-success bg-label-success' : ($isChosen ? 'border-danger bg-label-danger' : '') }}">
                            <i class="ti {{ $isCorrect ? 'tabler-circle-check text-success' : ($isChosen ? 'tabler-circle-x text-danger' : 'tabler-circle text-muted') }}"></i>
                            <span>{{ $option['body'] }}</span>
                            @if($isChosen)<small class="ms-auto text-muted">إجابة الطالب</small>@endif
                        </div>
                    @endforeach
                    @if($item->selected_option_id === null)<small class="text-muted"><i class="ti tabler-minus"></i> لم يُجب</small>@endif
                </div>
            </div>
        </div>
    @endforeach
</div>
