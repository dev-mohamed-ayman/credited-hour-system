{{-- @param \App\Models\Exam $exam  @param ?\App\Models\ExamAttempt $attempt --}}
@if($attempt && $attempt->isFinished())
    @if($exam->resultsVisible())
        <span class="pf-chip pf-chip--success"><i class="ti tabler-circle-check"></i> درجتك: {{ formatMark($attempt->score) }} / {{ formatMark($exam->total_marks) }}</span>
    @else
        <span class="pf-chip pf-chip--info"><i class="ti tabler-hourglass"></i> تم التسليم — النتيجة لم تُعلن بعد</span>
    @endif
@elseif($attempt)
    <span class="pf-chip pf-chip--danger"><i class="ti tabler-player-play"></i> جاري الحل</span>
@elseif($exam->isOpen())
    <span class="pf-chip pf-chip--danger"><i class="ti tabler-bolt"></i> متاح الآن حتى {{ arDate($exam->ends_at, 'j F — g:i A') }}</span>
@elseif($exam->isUpcoming())
    <span class="pf-chip pf-chip--gold"><i class="ti tabler-calendar"></i> يبدأ {{ arDate($exam->starts_at, 'l j F — g:i A') }}</span>
@else
    <span class="pf-chip pf-chip--muted"><i class="ti tabler-calendar-off"></i> انتهى — لم تدخل الامتحان</span>
@endif
