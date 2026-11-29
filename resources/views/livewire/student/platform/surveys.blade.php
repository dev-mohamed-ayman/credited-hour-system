<div x-data x-on:survey-scroll-top.window="window.scrollTo({ top: 0, behavior: 'smooth' })"
     x-on:survey-scroll-to-error.window="$nextTick(() => document.querySelector('.pfs-question.has-error')?.scrollIntoView({ behavior: 'smooth', block: 'center' }))">
    <style>
        .pfs-stars { display: flex; gap: .4rem; flex-wrap: wrap; }
        .pfs-star { flex: 1 1 3.5rem; min-width: 3.5rem; border: 2px solid var(--pf-border); background: #fff; border-radius: .9rem; padding: .55rem .25rem; text-align: center; transition: all .15s; }
        .pfs-star i { font-size: 1.6rem; color: #d4d8d2; display: block; }
        .pfs-star small { display: block; font-size: .72rem; color: var(--pf-muted); font-weight: 600; margin-top: .15rem; }
        .pfs-star.is-on { border-color: var(--pf-gold); background: var(--pf-gold-soft); }
        .pfs-star.is-on i { color: var(--pf-gold); }
        .pfs-choice { display: flex; align-items: center; gap: .75rem; padding: .85rem 1rem; border: 2px solid var(--pf-border); border-radius: .9rem; cursor: pointer; background: #fff; }
        .pfs-choice:has(input:checked) { border-color: var(--pf-green); background: var(--pf-green-soft); }
        .pfs-question.has-error { border-color: #e57373 !important; }
    </style>

    @if($survey && $course)
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="pf-hero mb-4">
                    <div class="position-relative" style="z-index: 1">
                        <p class="mb-1"><i class="ti tabler-clipboard-text"></i> مطلوب منك قبل استخدام المنصة</p>
                        <h1 class="mb-2">{{ $survey->title }}</h1>
                        <div class="d-flex flex-wrap gap-2">
                            <span class="pf-chip"><i class="ti tabler-book"></i> {{ $course->name }}</span>
                            <span class="pf-chip" dir="ltr">{{ $course->code }}</span>
                        </div>
                    </div>
                    <div class="position-relative mt-3" style="z-index: 1">
                        <div class="d-flex justify-content-between small mb-1" style="color: rgba(255,255,255,.85)">
                            <span>الاستبيان {{ $done + 1 }} من {{ $total }}</span>
                            <span>متبقي {{ $remaining }}</span>
                        </div>
                        <div class="progress" style="height: 6px; background: rgba(255,255,255,.18)">
                            <div class="progress-bar" style="width: {{ $total > 0 ? round($done / $total * 100) : 0 }}%; background: var(--pf-gold)"></div>
                        </div>
                    </div>
                </div>

                @if($survey->description)
                    <div class="alert alert-secondary" style="white-space: pre-line">{{ $survey->description }}</div>
                @endif

                <p class="small text-muted"><i class="ti tabler-shield-lock"></i> إجاباتك سرية ولا تظهر باسمك لأي أحد — تُعرض النتائج كإحصائيات مجمّعة فقط.</p>

                @error('answers')<div class="alert alert-danger">{{ $message }}</div>@enderror

                <form wire:submit="submit" class="d-grid gap-3">
                    @foreach($survey->questions as $question)
                        @php $hasError = $errors->has('answers.'.$question->id); @endphp
                        <div class="pf-card pfs-question {{ $hasError ? 'has-error' : '' }}" wire:key="survey-{{ $survey->id }}-{{ $course->id }}-q-{{ $question->id }}">
                            <div class="pf-card__body">
                                <p class="fw-bold mb-3">
                                    <span class="text-muted">{{ $loop->iteration }}.</span>
                                    {{ $question->body }}
                                    @if($question->is_required)<span class="text-danger">*</span>@else<small class="text-muted fw-normal">(اختياري)</small>@endif
                                </p>

                                @if($question->type === \App\Enums\SurveyQuestionType::RATING)
                                    @php $labels = [1 => 'ضعيف جدًا', 2 => 'ضعيف', 3 => 'مقبول', 4 => 'جيد', 5 => 'ممتاز']; $current = (int) ($answers[$question->id] ?? 0); @endphp
                                    <div class="pfs-stars" role="radiogroup">
                                        @foreach($labels as $stars => $label)
                                            <button type="button" class="pfs-star {{ $current >= $stars ? 'is-on' : '' }}" wire:click="rate({{ $question->id }}, {{ $stars }})" role="radio" aria-checked="{{ $current === $stars ? 'true' : 'false' }}" aria-label="{{ $label }}">
                                                <i class="ti {{ $current >= $stars ? 'tabler-star-filled' : 'tabler-star' }}"></i>
                                                <small>{{ $label }}</small>
                                            </button>
                                        @endforeach
                                    </div>
                                @elseif($question->type === \App\Enums\SurveyQuestionType::CHOICE)
                                    <div class="d-grid gap-2">
                                        @foreach($question->options ?? [] as $index => $option)
                                            <label class="pfs-choice">
                                                <input type="radio" class="form-check-input mt-0" name="q{{ $question->id }}" value="{{ $index }}" wire:model="answers.{{ $question->id }}">
                                                <span>{{ $option }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @else
                                    <textarea class="form-control" rows="3" maxlength="2000" wire:model="answers.{{ $question->id }}" placeholder="اكتب رأيك هنا..."></textarea>
                                @endif

                                @error('answers.'.$question->id)<div class="text-danger small mt-2"><i class="ti tabler-alert-circle"></i> {{ $message }}</div>@enderror
                            </div>
                        </div>
                    @endforeach

                    <button type="submit" class="btn btn-gold btn-lg w-100" wire:loading.attr="disabled" wire:target="submit">
                        <span wire:loading.remove wire:target="submit"><i class="ti tabler-send"></i> {{ $remaining > 1 ? 'إرسال والانتقال للتالي' : 'إرسال والدخول للمنصة' }}</span>
                        <span wire:loading wire:target="submit"><span class="spinner-border spinner-border-sm"></span> جاري الإرسال...</span>
                    </button>
                </form>
            </div>
        </div>
    @else
        <div class="pf-card">
            <div class="pf-empty">
                <div class="pf-empty__icon"><i class="ti tabler-circle-check"></i></div>
                <h3>لا توجد استبيانات مطلوبة</h3>
                <a href="{{ route('student.dashboard') }}" class="btn btn-primary mt-3">الدخول للمنصة</a>
            </div>
        </div>
    @endif
</div>
