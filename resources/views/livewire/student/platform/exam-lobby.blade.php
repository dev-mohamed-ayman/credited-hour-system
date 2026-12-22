<div>
    <a href="{{ route('student.exams.index') }}" class="pf-back"><i class="ti tabler-arrow-right"></i> الامتحانات</a>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="pf-card overflow-hidden">
                <div class="pf-hero rounded-0" style="box-shadow: none">
                    <div class="d-flex flex-wrap gap-2 mb-2 position-relative" style="z-index: 1">
                        <span class="pf-chip" dir="ltr">{{ $exam->course?->code }}</span>
                        <span class="pf-chip">{{ $exam->course?->name }}</span>
                    </div>
                    <h1 class="position-relative" style="z-index: 1">{{ $exam->title }}</h1>
                    <div class="pf-hero__stats mt-3">
                        <div class="pf-hero__stat"><span>عدد الأسئلة</span><strong>{{ $exam->questions_count }}</strong></div>
                        <div class="pf-hero__stat"><span>المدة</span><strong>{{ $exam->duration_minutes }} <small style="font-size: .8rem">دقيقة</small></strong></div>
                        <div class="pf-hero__stat"><span>الدرجة</span><strong>{{ formatMark($exam->total_marks) }}</strong></div>
                    </div>
                </div>

                <div class="pf-card__body">
                    @if($attempt)
                        <div class="text-center py-3">
                            @if($finishedAttempts->count() > 1)
                                <p class="small text-muted mb-2"><i class="ti tabler-trophy"></i> يُحتسب لك أعلى درجة من محاولاتك ({{ $finishedAttempts->count() }} محاولات)</p>
                            @endif
                            @if($resultsVisible)
                                @php($percent = $exam->total_marks > 0 ? round((float) $attempt->score / (float) $exam->total_marks * 100) : 0)
                                <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle"
                                     style="width: 8.5rem; height: 8.5rem; background: conic-gradient({{ $percent >= 50 ? '#1b7a43' : '#c62828' }} {{ $percent * 3.6 }}deg, #eef0ec 0deg);">
                                    <div class="bg-white rounded-circle d-flex flex-column align-items-center justify-content-center" style="width: 7rem; height: 7rem">
                                        <strong class="fs-3 text-heading">{{ formatMark($attempt->score) }}</strong>
                                        <small class="text-muted">من {{ formatMark($exam->total_marks) }}</small>
                                    </div>
                                </div>
                                <h2 class="h4 fw-bold mb-1">{{ $percent >= 50 ? 'أحسنت! 🎉' : 'حظ أوفر المرة القادمة' }}</h2>
                                <p class="text-muted mb-0">أجبت إجابة صحيحة على {{ $attempt->correct_count }} من {{ $exam->questions_count }} سؤال</p>
                            @else
                                <div class="pf-empty__icon"><i class="ti tabler-circle-check"></i></div>
                                <h2 class="h4 fw-bold mb-1">تم تسليم إجاباتك بنجاح</h2>
                                <p class="text-muted mb-0">
                                    @if($exam->result_visibility === \App\Enums\ExamResultVisibility::AFTER_CLOSE)
                                        ستظهر النتيجة بعد انتهاء موعد الامتحان ({{ arDate($exam->ends_at, 'l j F — g:i A') }}).
                                    @else
                                        ستظهر النتيجة هنا فور إعلانها من دكتور المادة.
                                    @endif
                                </p>
                            @endif
                            <p class="small text-muted mt-3 mb-0">
                                <i class="ti tabler-clock"></i> سُلّم {{ arDate($attempt->submitted_at, 'l j F — g:i A') }}
                                @if($attempt->status === \App\Enums\ExamAttemptStatus::EXPIRED) (تلقائيًا عند انتهاء الوقت) @elseif($attempt->status === \App\Enums\ExamAttemptStatus::TERMINATED) (تلقائيًا بسبب تكرار المخالفات) @endif
                            </p>
                        </div>

                        @if($finishedAttempts->count() > 1)
                            <div class="table-responsive mb-2">
                                <table class="table table-sm text-center mb-0">
                                    <thead class="table-light"><tr><th>المحاولة</th><th>التسليم</th><th>الدرجة</th></tr></thead>
                                    <tbody>
                                        @foreach($finishedAttempts as $finished)
                                            <tr wire:key="finished-attempt-{{ $finished->id }}" class="{{ $finished->is($attempt) ? 'table-success' : '' }}">
                                                <td>{{ $finished->attempt_number }}</td>
                                                <td class="small">{{ arDate($finished->submitted_at, 'j F — g:i A') }}</td>
                                                <td class="fw-semibold">{{ $resultsVisible ? formatMark($finished->score).' / '.formatMark($exam->total_marks) : '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        @if($exam->max_attempts > 1 && $remainingAttempts === 0)
                            <p class="small text-muted text-center mb-0"><i class="ti tabler-lock"></i> استنفدت كل المحاولات المتاحة ({{ $exam->max_attempts }}).</p>
                        @endif
                    @endif

                    @if(! $attempt && ! $canStart && $startError)
                        <div class="pf-empty py-3">
                            <div class="pf-empty__icon"><i class="ti tabler-calendar-time"></i></div>
                            <h3>لا يمكن بدء الامتحان الآن</h3>
                            <p>{{ $startError }}</p>
                        </div>
                    @elseif($canStart)
                        @if($attempt)<hr class="my-4">@endif
                        <h2 class="pf-section-title"><i class="ti tabler-info-circle"></i> {{ $attempt ? 'محاولة جديدة — متبقي لك '.$remainingAttempts.' من '.$exam->max_attempts : 'تعليمات قبل البدء' }}</h2>
                        @if($exam->instructions)
                            <div class="alert alert-secondary" style="white-space: pre-line">{{ $exam->instructions }}</div>
                        @endif
                        <ul class="list-unstyled d-grid gap-2 mb-4">
                            @if($exam->max_attempts > 1)
                                <li class="d-flex gap-2"><i class="ti tabler-repeat text-primary fs-5"></i> <span>لديك <strong>{{ $exam->max_attempts }} محاولات</strong> (المتبقي {{ $remainingAttempts }})، ويُحتسب لك <strong>أعلى درجة</strong>. كل محاولة بأسئلة جديدة، وبمجرد البدء يبدأ العد التنازلي ولا يتوقف.</span></li>
                            @else
                                <li class="d-flex gap-2"><i class="ti tabler-repeat-off text-danger fs-5"></i> <span>لديك <strong>محاولة واحدة فقط</strong>، وبمجرد البدء يبدأ العد التنازلي ولا يتوقف.</span></li>
                            @endif
                            <li class="d-flex gap-2"><i class="ti tabler-clock text-warning fs-5"></i> <span>مدة الامتحان <strong>{{ $exam->duration_minutes }} دقيقة</strong>، وأقصى موعد للتسليم {{ arDate($exam->ends_at, 'l j F — g:i A') }}.</span></li>
                            <li class="d-flex gap-2"><i class="ti tabler-device-floppy text-success fs-5"></i> <span>إجاباتك <strong>تُحفظ تلقائيًا</strong> فور اختيارها، ولو انقطع الإنترنت أو أُغلق المتصفح ارجع لنفس الصفحة وكمّل.</span></li>
                            <li class="d-flex gap-2"><i class="ti tabler-send text-primary fs-5"></i> <span>عند انتهاء الوقت تُسلَّم إجاباتك تلقائيًا.</span></li>
                            @if($exam->require_fullscreen)
                                <li class="d-flex gap-2"><i class="ti tabler-arrows-maximize text-info fs-5"></i> <span>الامتحان يعمل في <strong>وضع ملء الشاشة</strong>، ولن تظهر الأسئلة خارجه.</span></li>
                            @endif
                            <li class="d-flex gap-2"><i class="ti tabler-eye-off text-danger fs-5"></i> <span>الخروج من تبويب الامتحان أو من المتصفح أو محاولة أخذ لقطة شاشة <strong>تُسجَّل كمخالفة</strong> بتوقيتها وتظهر للدكتور، وكذلك فتح الامتحان على جهاز آخر.</span></li>
                            @if($exam->max_violations)
                                <li class="d-flex gap-2"><i class="ti tabler-ban text-danger fs-5"></i> <span>عند الوصول إلى <strong>{{ $exam->max_violations }} مخالفات</strong> يُسلَّم امتحانك تلقائيًا بالإجابات الحالية.</span></li>
                            @endif
                            <li class="d-flex gap-2"><i class="ti tabler-id text-info fs-5"></i> <span>صفحة الامتحان تحمل اسمك وكودك كعلامة مائية، فأي صورة منها تُنسب إليك.</span></li>
                            <li class="d-flex gap-2"><i class="ti tabler-bell-off text-warning fs-5"></i> <span>أغلق التطبيقات والإشعارات الأخرى قبل البدء حتى لا تُحسب عليك مخالفة بالخطأ.</span></li>
                        </ul>
                        <button type="button" class="btn btn-gold btn-lg w-100 btn-icon-text justify-content-center" wire:loading.attr="disabled" wire:target="start"
                                onclick="confirmAction('بدء الامتحان', 'سيبدأ العد التنازلي ({{ $exam->duration_minutes }} دقيقة) فور التأكيد. هل أنت مستعد؟', () => @this.call('start'), false, 'ابدأ الآن')">
                            <span wire:loading.remove wire:target="start"><i class="ti tabler-player-play"></i> {{ $attempt ? 'ابدأ المحاولة رقم '.($finishedAttempts->max('attempt_number') + 1) : 'ابدأ الامتحان' }}</span>
                            <span wire:loading wire:target="start"><span class="spinner-border spinner-border-sm"></span> جاري التجهيز...</span>
                        </button>
                    @endif
                </div>
            </div>

            @if($review->isNotEmpty())
                <h2 class="pf-section-title mt-4"><i class="ti tabler-list-check"></i> مراجعة الإجابات</h2>
                @foreach($review as $item)
                    <div class="pf-card mb-3" wire:key="review-{{ $item->id }}">
                        <div class="pf-card__body">
                            <div class="d-flex gap-2 mb-3">
                                <span class="badge {{ $item->is_correct ? 'bg-success' : 'bg-danger' }} rounded-pill align-self-start">{{ $loop->iteration }}</span>
                                <p class="fw-bold mb-0" style="white-space: pre-line">{{ $item->body() }}</p>
                            </div>
                            <div class="d-grid gap-2">
                                @foreach($item->options() as $option)
                                    @php($isCorrect = (int) $option['id'] === (int) $item->correct_option_id)
                                    @php($isChosen = (int) $option['id'] === (int) $item->selected_option_id)
                                    <div class="border rounded-3 px-3 py-2 d-flex align-items-center gap-2 {{ $isCorrect ? 'border-success bg-label-success' : ($isChosen ? 'border-danger bg-label-danger' : '') }}">
                                        <i class="ti {{ $isCorrect ? 'tabler-circle-check text-success' : ($isChosen ? 'tabler-circle-x text-danger' : 'tabler-circle text-muted') }}"></i>
                                        <span>{{ $option['body'] }}</span>
                                        @if($isChosen)<small class="ms-auto text-muted">إجابتك</small>@endif
                                    </div>
                                @endforeach
                                @if($item->selected_option_id === null)
                                    <small class="text-danger"><i class="ti tabler-alert-circle"></i> لم تُجب على هذا السؤال</small>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</div>
