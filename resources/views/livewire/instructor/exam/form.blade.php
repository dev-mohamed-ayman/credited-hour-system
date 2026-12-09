<div>
    <a href="{{ route('instructor.courses.exams', [$course, 'term' => $termKey]) }}" class="pf-back"><i class="ti tabler-arrow-right"></i> امتحانات {{ $course->name }}</a>
    <div class="pf-page-head">
        <div>
            <h1>{{ $isEditing ? 'تعديل الامتحان' : 'امتحان جديد' }}</h1>
            <p>{{ $course->name }} · بنك الأسئلة: {{ $bankTotal }} سؤال مفعّل</p>
        </div>
    </div>

    @if($locked)
        <div class="alert alert-warning d-flex gap-2"><i class="ti tabler-lock fs-4"></i> بدأ طلاب حل هذا الامتحان، لذلك تم قفل التوقيت وعدد الأسئلة والدرجات. يمكنك تعديل العنوان والتعليمات وتمديد موعد النهاية وطريقة إظهار النتيجة.</div>
    @endif

    @if($bankTotal === 0)
        <div class="alert alert-danger d-flex align-items-center gap-2">
            <i class="ti tabler-database-off fs-4"></i>
            <span>بنك أسئلة المادة فارغ. <a href="{{ route('instructor.courses.questions', [$course, 'term' => $termKey]) }}" class="fw-bold">أضف أسئلة أولًا</a> قبل نشر الامتحان.</span>
        </div>
    @endif

    <form wire:submit="save(false)">
        <div class="row g-4">
            <div class="col-lg-8 d-grid gap-4">
                <section class="pf-card">
                    <div class="pf-card__head"><h2><i class="ti tabler-file-description"></i> بيانات الامتحان</h2></div>
                    <div class="pf-card__body d-grid gap-3">
                        <div>
                            <label class="form-label">عنوان الامتحان</label>
                            <input type="text" class="form-control @error('title') is-invalid @enderror" wire:model="title" placeholder="مثال: اختبار الأسبوع الثالث">
                            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="form-label">تعليمات للطلاب <small class="text-muted">(اختياري)</small></label>
                            <textarea class="form-control" rows="3" wire:model="instructions"></textarea>
                        </div>
                    </div>
                </section>

                <section class="pf-card">
                    <div class="pf-card__head"><h2><i class="ti tabler-clock"></i> التوقيت</h2></div>
                    <div class="pf-card__body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">يبدأ في</label>
                                <input type="datetime-local" class="form-control @error('starts_at') is-invalid @enderror" wire:model="starts_at" @disabled($locked)>
                                @error('starts_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">آخر موعد للتسليم</label>
                                <input type="datetime-local" class="form-control @error('ends_at') is-invalid @enderror" wire:model="ends_at">
                                @error('ends_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">مدة الحل لكل طالب (دقيقة)</label>
                                <input type="number" min="1" class="form-control @error('duration_minutes') is-invalid @enderror" wire:model="duration_minutes" @disabled($locked)>
                                @error('duration_minutes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">عدد المحاولات لكل طالب</label>
                                <input type="number" min="1" max="10" class="form-control @error('max_attempts') is-invalid @enderror" wire:model="max_attempts">
                                @error('max_attempts')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <small class="text-muted">كل محاولة بأسئلة جديدة، ويُحتسب للطالب أعلى درجة.@if($locked) يمكن زيادة العدد فقط بعد بدء الطلاب.@endif</small>
                            </div>
                            <div class="col-12">
                                <p class="small text-muted mb-0"><i class="ti tabler-info-circle"></i> يستطيع الطالب البدء في أي وقت داخل الفترة، ويبدأ عدّاده من لحظة دخوله. لو دخل متأخرًا ينتهي وقته عند آخر موعد للتسليم.</p>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="pf-card">
                    <div class="pf-card__head"><h2><i class="ti tabler-arrows-shuffle"></i> الأسئلة</h2></div>
                    <div class="pf-card__body d-grid gap-3">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">عدد الأسئلة لكل طالب</label>
                                <input type="number" min="1" class="form-control @error('questions_count') is-invalid @enderror" wire:model.live.debounce.400ms="questions_count" @disabled($locked)>
                                @error('questions_count')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">الدرجة الكلية</label>
                                <input type="number" min="1" step="0.5" class="form-control @error('total_marks') is-invalid @enderror" wire:model="total_marks" @disabled($locked)>
                                @error('total_marks')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        @if($availableTopics->isNotEmpty())
                            <div>
                                <label class="form-label d-block">اسحب الأسئلة من المواضيع <small class="text-muted">(بدون تحديد = كل البنك)</small></label>
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach($availableTopics as $topicName => $count)
                                        <input type="checkbox" class="btn-check" id="topic-{{ md5($topicName) }}" value="{{ $topicName }}" wire:model.live="topics" @disabled($locked)>
                                        <label class="btn btn-sm btn-outline-primary rounded-pill" for="topic-{{ md5($topicName) }}">{{ $topicName }} ({{ $count }})</label>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="alert {{ $eligibleCount >= $questions_count ? 'alert-success' : 'alert-danger' }} d-flex align-items-center gap-2 mb-0">
                            <i class="ti {{ $eligibleCount >= $questions_count ? 'tabler-circle-check' : 'tabler-alert-triangle' }} fs-4"></i>
                            <span>
                                سيُسحب <strong>{{ $questions_count }}</strong> سؤال عشوائيًا لكل طالب من <strong>{{ $eligibleCount }}</strong> سؤال متاح.
                                @if($eligibleCount < $questions_count) أضف أسئلة للبنك أو قلّل العدد. @elseif($eligibleCount === $questions_count) <br><small>كل الطلاب سيحصلون على نفس الأسئلة (بترتيب مختلف) — يُفضّل أن يكون البنك أكبر من عدد الأسئلة.</small> @endif
                            </span>
                        </div>

                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="shuffle" wire:model="shuffle_options" @disabled($locked)>
                            <label class="form-check-label" for="shuffle">خلط ترتيب الاختيارات لكل طالب</label>
                        </div>
                    </div>
                </section>

                <section class="pf-card">
                    <div class="pf-card__head"><h2><i class="ti tabler-shield-lock"></i> الحماية ومنع الغش</h2></div>
                    <div class="pf-card__body d-grid gap-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="requireFullscreen" wire:model="require_fullscreen" @disabled($locked)>
                            <label class="form-check-label" for="requireFullscreen">إجبار الطالب على وضع ملء الشاشة <small class="text-muted">(على الأجهزة التي تدعمه — الآيفون لا يدعمه)</small></label>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">التسليم التلقائي بعد عدد مخالفات</label>
                            <input type="number" min="1" max="50" class="form-control @error('max_violations') is-invalid @enderror" wire:model="max_violations" placeholder="بدون تسليم تلقائي" @disabled($locked)>
                            @error('max_violations')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <p class="small text-muted mb-0"><i class="ti tabler-info-circle"></i> المخالفة = الخروج من تبويب الامتحان، أو من نافذة المتصفح لأكثر من ثانيتين، أو الضغط على زر لقطة الشاشة. كل مخالفة تُسجَّل بتوقيتها وتظهر في نتيجة الطالب. اترك الحقل فارغًا للتسجيل فقط بدون تسليم تلقائي.</p>
                    </div>
                </section>
            </div>

            <div class="col-lg-4">
                <section class="pf-card" style="position: sticky; top: 5.5rem">
                    <div class="pf-card__head"><h2><i class="ti tabler-report"></i> النتيجة</h2></div>
                    <div class="pf-card__body d-grid gap-2">
                        @foreach($visibilities as $value => $label)
                            <label class="border rounded-3 p-3 d-flex gap-2 cursor-pointer {{ $result_visibility === $value ? 'border-primary bg-label-primary' : '' }}">
                                <input class="form-check-input mt-1" type="radio" value="{{ $value }}" wire:model.live="result_visibility">
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" id="showAnswers" wire:model="show_correct_answers">
                            <label class="form-check-label" for="showAnswers">إظهار الإجابات الصحيحة للطالب مع النتيجة</label>
                        </div>
                        <hr>
                        @if($isPublished)
                            <button type="submit" class="btn btn-primary w-100" wire:loading.attr="disabled" wire:target="save">
                                <i class="ti tabler-device-floppy"></i> حفظ التعديلات
                            </button>
                        @else
                            <button type="button" class="btn btn-gold w-100" wire:click="save(true)" wire:loading.attr="disabled" wire:target="save">
                                <i class="ti tabler-world"></i> حفظ ونشر للطلاب
                            </button>
                            <button type="submit" class="btn btn-label-secondary w-100" wire:loading.attr="disabled" wire:target="save">
                                <i class="ti tabler-device-floppy"></i> حفظ كمسودة
                            </button>
                        @endif
                        <div wire:loading wire:target="save" class="text-center small text-muted"><span class="spinner-border spinner-border-sm"></span> جاري الحفظ...</div>
                    </div>
                </section>
            </div>
        </div>
    </form>
</div>
