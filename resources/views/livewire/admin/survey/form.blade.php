<div>
    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="mb-0 fw-bold text-heading">{{ $surveyId ? 'تعديل استبيان' : 'استبيان جديد' }}</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb breadcrumb-style1 mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('surveys.index') }}">استبيانات المواد</a></li>
                    <li class="breadcrumb-item active">{{ $surveyId ? 'تعديل' : 'إضافة' }}</li>
                </ol>
            </nav>
        </div>
    </div>

    @if($locked)
        <div class="alert alert-warning d-flex gap-2"><i class="ti tabler-lock"></i> بدأ الطلاب الإجابة على هذا الاستبيان، لذلك تم قفل الأسئلة والترم حفاظًا على صحة النتائج. يمكنك تعديل العنوان والمواعيد وإضافة مواد جديدة أو إيقاف الاستبيان.</div>
    @endif

    <form wire:submit="save">
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card mb-4">
                    <div class="card-header"><h5 class="card-title mb-0">بيانات الاستبيان</h5></div>
                    <div class="card-body d-grid gap-3">
                        <div>
                            <label class="form-label">العنوان <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('title') is-invalid @enderror" wire:model="title">
                            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="form-label">وصف / رسالة للطلاب</label>
                            <textarea class="form-control" rows="2" wire:model="description" placeholder="مثال: رأيك يساعدنا على تحسين العملية التعليمية"></textarea>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">الترم</label>
                                <select class="form-select" wire:model.live="termKey" @disabled($locked)>
                                    @foreach($terms as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">يبدأ <small class="text-muted">(اختياري)</small></label>
                                <input type="datetime-local" class="form-control" wire:model="starts_at">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">ينتهي <small class="text-muted">(اختياري)</small></label>
                                <input type="datetime-local" class="form-control @error('ends_at') is-invalid @enderror" wire:model="ends_at">
                                @error('ends_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="is_active" wire:model="is_active">
                                <label class="form-check-label" for="is_active">مفعّل (إجباري على الطلاب الآن)</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="show_results" wire:model="show_results_to_instructors">
                                <label class="form-check-label" for="show_results">يرى دكتور المادة نتائج مادته</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h5 class="card-title mb-0">الأسئلة ({{ count($questions) }})</h5>
                        @unless($locked)
                            <div class="d-flex flex-wrap gap-1">
                                <button type="button" class="btn btn-sm btn-label-primary" wire:click="addQuestion('rating')"><i class="ti tabler-star"></i> تقييم</button>
                                <button type="button" class="btn btn-sm btn-label-primary" wire:click="addQuestion('choice')"><i class="ti tabler-list"></i> اختيار</button>
                                <button type="button" class="btn btn-sm btn-label-primary" wire:click="addQuestion('text')"><i class="ti tabler-message"></i> نصي</button>
                                <button type="button" class="btn btn-sm btn-label-secondary" wire:click="addTemplate"><i class="ti tabler-template"></i> أسئلة تقييم جاهزة</button>
                            </div>
                        @endunless
                    </div>
                    <div class="card-body d-grid gap-3">
                        @error('questions')<div class="alert alert-danger py-2 mb-0">{{ $message }}</div>@enderror
                        @foreach($questions as $index => $question)
                            <div class="border rounded-3 p-3" wire:key="survey-question-{{ $index }}">
                                <div class="d-flex gap-2 align-items-start">
                                    <span class="badge bg-label-primary rounded-pill mt-2">{{ $index + 1 }}</span>
                                    <div class="flex-grow-1 d-grid gap-2">
                                        <div class="row g-2">
                                            <div class="col-md-8">
                                                <input type="text" class="form-control @error('questions.'.$index.'.body') is-invalid @enderror" wire:model="questions.{{ $index }}.body" placeholder="نص السؤال" @disabled($locked)>
                                                @error('questions.'.$index.'.body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="col-md-4">
                                                <select class="form-select" wire:model.live="questions.{{ $index }}.type" @disabled($locked)>
                                                    @foreach($types as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                                                </select>
                                            </div>
                                        </div>
                                        @if($question['type'] === 'choice')
                                            <div class="d-grid gap-1 ps-md-3">
                                                @foreach($question['options'] as $optionIndex => $option)
                                                    <div class="input-group input-group-sm" wire:key="survey-question-{{ $index }}-option-{{ $optionIndex }}">
                                                        <span class="input-group-text">{{ $optionIndex + 1 }}</span>
                                                        <input type="text" class="form-control @error('questions.'.$index.'.options.'.$optionIndex) is-invalid @enderror" wire:model="questions.{{ $index }}.options.{{ $optionIndex }}" placeholder="الاختيار" @disabled($locked)>
                                                        @if(! $locked && count($question['options']) > 2)
                                                            <button type="button" class="btn btn-label-secondary" wire:click="removeOption({{ $index }}, {{ $optionIndex }})"><i class="ti tabler-x"></i></button>
                                                        @endif
                                                    </div>
                                                @endforeach
                                                @error('questions.'.$index.'.options')<small class="text-danger">{{ $message }}</small>@enderror
                                                @unless($locked)<button type="button" class="btn btn-link btn-sm p-0 text-start" wire:click="addOption({{ $index }})"><i class="ti tabler-plus"></i> إضافة اختيار</button>@endunless
                                            </div>
                                        @elseif($question['type'] === 'rating')
                                            <small class="text-muted ps-md-3">⭐ يختار الطالب من 1 (ضعيف جدًا) إلى 5 (ممتاز)</small>
                                        @endif
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="req-{{ $index }}" wire:model="questions.{{ $index }}.is_required" @disabled($locked)>
                                            <label class="form-check-label small" for="req-{{ $index }}">إجباري</label>
                                        </div>
                                    </div>
                                    @unless($locked)
                                        <div class="d-flex flex-column gap-1">
                                            <button type="button" class="btn btn-sm btn-icon btn-text-secondary" wire:click="moveQuestion({{ $index }}, -1)" @disabled($index === 0) title="لأعلى"><i class="ti tabler-arrow-up"></i></button>
                                            <button type="button" class="btn btn-sm btn-icon btn-text-secondary" wire:click="moveQuestion({{ $index }}, 1)" @disabled($index === count($questions) - 1) title="لأسفل"><i class="ti tabler-arrow-down"></i></button>
                                            <button type="button" class="btn btn-sm btn-icon btn-text-danger" wire:click="removeQuestion({{ $index }})" title="حذف"><i class="ti tabler-trash"></i></button>
                                        </div>
                                    @endunless
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card" style="position: sticky; top: 5rem">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">المواد ({{ count($courseIds) }})</h5>
                        @if(count($courseIds))<button type="button" class="btn btn-sm btn-link text-danger p-0" wire:click="clearCourses">مسح الكل</button>@endif
                    </div>
                    <div class="card-body">
                        @error('courseIds')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <select class="form-select form-select-sm" wire:model.live="specialization_id">
                                    <option value="">كل التخصصات</option>
                                    @foreach($specializations as $specialization)<option value="{{ $specialization->id }}">{{ $specialization->name }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <select class="form-select form-select-sm" wire:model.live="level_id">
                                    <option value="">كل الفرق</option>
                                    @foreach($levels as $level)<option value="{{ $level->id }}">{{ $level->name }}</option>@endforeach
                                </select>
                            </div>
                        </div>
                        <div class="input-group input-group-sm mb-2">
                            <input type="text" class="form-control" wire:model.live.debounce.300ms="courseSearch" placeholder="بحث بالكود أو الاسم">
                            <button type="button" class="btn btn-label-primary" wire:click="selectFiltered">تحديد الظاهر ({{ $courses->count() }})</button>
                        </div>
                        <div class="border rounded overflow-auto" style="max-height: 380px">
                            @forelse($courses as $course)
                                <label class="d-flex align-items-center gap-2 px-3 py-2 border-bottom cursor-pointer" wire:key="survey-course-{{ $course->id }}">
                                    <input type="checkbox" class="form-check-input mt-0" value="{{ $course->id }}" wire:model.live="courseIds">
                                    <span class="badge bg-label-primary">{{ $course->code }}</span>
                                    <span class="flex-grow-1 small">{{ $course->name }}</span>
                                </label>
                            @empty
                                <p class="text-center text-muted small py-4 mb-0">لا توجد مواد لهذا الفصل الدراسي بالفلاتر الحالية</p>
                            @endforelse
                        </div>
                        @if($selectedCourses->isNotEmpty())
                            <div class="d-flex flex-wrap gap-1 mt-3">
                                @foreach($selectedCourses as $course)<span class="badge bg-label-success">{{ $course->code }}</span>@endforeach
                            </div>
                        @endif
                    </div>
                    <div class="card-footer d-flex justify-content-end gap-2">
                        <a href="{{ route('surveys.index') }}" class="btn btn-label-secondary">إلغاء</a>
                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                            <span wire:loading.remove wire:target="save"><i class="ti tabler-device-floppy me-1"></i> حفظ</span>
                            <span wire:loading wire:target="save"><span class="spinner-border spinner-border-sm"></span> جاري الحفظ...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
