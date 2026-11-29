<div>
    @include('livewire.instructor.partials.course-header')

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3"><div class="pf-card pf-card__body py-3"><small class="text-muted d-block">إجمالي الأسئلة</small><strong class="fs-4">{{ $totalCount }}</strong></div></div>
        <div class="col-6 col-md-3"><div class="pf-card pf-card__body py-3"><small class="text-muted d-block">المفعّلة</small><strong class="fs-4 text-success">{{ $activeCount }}</strong></div></div>
        <div class="col-md-6">
            <div class="pf-card pf-card__body py-3 h-100 d-flex flex-wrap gap-2 align-items-center">
                @if($isCurrentTerm)
                    <button type="button" class="btn btn-primary btn-icon-text" wire:click="create"><i class="ti tabler-plus"></i> سؤال جديد</button>
                    <button type="button" class="btn btn-label-primary btn-icon-text" wire:click="$set('showImport', true)"><i class="ti tabler-file-spreadsheet"></i> استيراد من Excel</button>
                @else
                    <span class="text-muted small">البنك للعرض فقط من ترم سابق.</span>
                @endif
            </div>
        </div>
    </div>

    <div class="pf-card mb-3">
        <div class="pf-card__body py-3">
            <div class="row g-2">
                <div class="col-md-6">
                    <div class="input-group input-group-merge">
                        <span class="input-group-text"><i class="ti tabler-search"></i></span>
                        <input type="text" class="form-control" placeholder="ابحث في نص السؤال..." wire:model.live.debounce.300ms="search">
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <select class="form-select" wire:model.live="topicFilter">
                        <option value="">كل المواضيع</option>
                        @foreach($topics as $topicName => $count)
                            <option value="{{ $topicName }}">{{ $topicName }} ({{ $count }})</option>
                        @endforeach
                        <option value="__none">بدون موضوع</option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <select class="form-select" wire:model.live="statusFilter">
                        <option value="">كل الحالات</option>
                        <option value="active">مفعّل</option>
                        <option value="inactive">معطّل</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="pf-card">
        @if($questions->isEmpty())
            <div class="pf-empty">
                <div class="pf-empty__icon"><i class="ti tabler-database-off"></i></div>
                <h3>{{ $totalCount === 0 ? 'بنك الأسئلة فارغ' : 'لا توجد نتائج' }}</h3>
                <p>{{ $totalCount === 0 ? 'أضف أسئلة الاختيار من متعدد أو الصح والخطأ يدويًا، أو استوردها دفعة واحدة من ملف Excel.' : 'جرّب تغيير البحث أو الفلاتر.' }}</p>
            </div>
        @else
            <ul class="pf-list">
                @foreach($questions as $question)
                    <li class="pf-list__item align-items-start {{ $question->is_active ? '' : 'opacity-50' }}" wire:key="question-{{ $question->id }}" x-data="{ open: false }">
                        <span class="pf-list__icon"><i class="ti {{ $question->type === \App\Enums\QuestionType::TRUE_FALSE ? 'tabler-toggle-left' : 'tabler-list-check' }}"></i></span>
                        <div class="pf-list__main">
                            <p class="pf-list__title" style="white-space: pre-line">{{ \Illuminate\Support\Str::limit($question->body, 220) }}</p>
                            <p class="pf-list__sub">
                                <span class="badge bg-label-secondary">{{ $question->type->label() }}</span>
                                @if($question->topic)<span class="badge bg-label-info">{{ $question->topic }}</span>@endif
                                <button type="button" class="btn btn-link btn-sm p-0" @click="open = !open"><span x-text="open ? 'إخفاء الاختيارات' : 'عرض الاختيارات'"></span></button>
                            </p>
                            <ol class="mt-2 mb-0 ps-3 small" x-show="open" x-collapse>
                                @foreach($question->options as $option)
                                    <li class="{{ $option->is_correct ? 'text-success fw-bold' : '' }}">{{ $option->body }} @if($option->is_correct)<i class="ti tabler-check"></i>@endif</li>
                                @endforeach
                            </ol>
                        </div>
                        @if($isCurrentTerm)
                            <div class="pf-list__actions">
                                <div class="form-check form-switch m-0 d-flex align-items-center" title="{{ $question->is_active ? 'مفعّل' : 'معطّل' }}">
                                    <input class="form-check-input" type="checkbox" @checked($question->is_active) wire:click="toggleActive({{ $question->id }})">
                                </div>
                                <button type="button" class="btn btn-sm btn-icon btn-label-primary" wire:click="edit({{ $question->id }})" title="تعديل"><i class="ti tabler-edit"></i></button>
                                <button type="button" class="btn btn-sm btn-icon btn-label-danger" title="حذف"
                                        onclick="confirmAction('حذف السؤال', 'لن يظهر السؤال في الامتحانات الجديدة (الامتحانات التي حُلّت تظل كما هي).', () => @this.call('delete', {{ $question->id }}))"><i class="ti tabler-trash"></i></button>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if($questions->hasPages())
                <div class="pf-card__body border-top">{{ $questions->links() }}</div>
            @endif
        @endif
    </div>

    @if($showForm)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,.45)">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
                <form class="modal-content" wire:submit="save">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $editingId ? 'تعديل سؤال' : 'سؤال جديد' }}</h5>
                        <button type="button" class="btn-close" wire:click="$set('showForm', false)"></button>
                    </div>
                    <div class="modal-body d-grid gap-3">
                        <div class="d-flex gap-2">
                            @foreach($types as $questionType)
                                <input type="radio" class="btn-check" id="type-{{ $questionType->value }}" value="{{ $questionType->value }}" wire:model.live="type">
                                <label class="btn btn-outline-primary flex-fill" for="type-{{ $questionType->value }}">{{ $questionType->label() }}</label>
                            @endforeach
                        </div>
                        <div>
                            <label class="form-label">نص السؤال</label>
                            <textarea class="form-control @error('body') is-invalid @enderror" rows="3" wire:model="body" placeholder="اكتب السؤال هنا..."></textarea>
                            @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="form-label">الموضوع / الفصل <small class="text-muted">(اختياري — يفيد في اختيار أسئلة الامتحان)</small></label>
                            <input type="text" class="form-control" wire:model="topic" list="questionTopics" placeholder="مثال: الفصل الأول">
                            <datalist id="questionTopics">@foreach($topics as $topicName => $count)<option value="{{ $topicName }}">@endforeach</datalist>
                        </div>

                        @if($type === \App\Enums\QuestionType::TRUE_FALSE->value)
                            <div>
                                <label class="form-label">الإجابة الصحيحة</label>
                                <div class="d-flex gap-2">
                                    <input type="radio" class="btn-check" id="tf-true" value="0" wire:model="correct">
                                    <label class="btn btn-outline-success flex-fill" for="tf-true"><i class="ti tabler-check"></i> صح</label>
                                    <input type="radio" class="btn-check" id="tf-false" value="1" wire:model="correct">
                                    <label class="btn btn-outline-danger flex-fill" for="tf-false"><i class="ti tabler-x"></i> خطأ</label>
                                </div>
                            </div>
                        @else
                            <div>
                                <label class="form-label">الاختيارات <small class="text-muted">(حدد الإجابة الصحيحة بالدائرة)</small></label>
                                <div class="d-grid gap-2">
                                    @foreach($options as $index => $option)
                                        <div class="input-group" wire:key="option-input-{{ $index }}">
                                            <span class="input-group-text">
                                                <input class="form-check-input mt-0" type="radio" value="{{ $index }}" wire:model="correct" aria-label="الإجابة الصحيحة">
                                            </span>
                                            <input type="text" class="form-control @error('options.'.$index) is-invalid @enderror" wire:model="options.{{ $index }}" placeholder="الاختيار {{ $index + 1 }}">
                                            @if(count($options) > 2)
                                                <button type="button" class="btn btn-label-secondary" wire:click="removeOption({{ $index }})" aria-label="حذف الاختيار"><i class="ti tabler-x"></i></button>
                                            @endif
                                        </div>
                                        @error('options.'.$index)<small class="text-danger">{{ $message }}</small>@enderror
                                    @endforeach
                                </div>
                                @if(count($options) < \App\Services\Platform\QuestionBankService::MAX_OPTIONS)
                                    <button type="button" class="btn btn-link px-0 mt-1" wire:click="addOption"><i class="ti tabler-plus"></i> إضافة اختيار</button>
                                @endif
                                @error('correct')<div class="text-danger small">{{ $message }}</div>@enderror
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer justify-content-between">
                        @unless($editingId)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="keepOpen" wire:model="keepOpen">
                                <label class="form-check-label" for="keepOpen">إضافة سؤال آخر بعد الحفظ</label>
                            </div>
                        @else
                            <span></span>
                        @endunless
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-label-secondary" wire:click="$set('showForm', false)">إلغاء</button>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">حفظ</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if($showImport)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,.45)">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title">استيراد أسئلة من Excel</h5><button type="button" class="btn-close" wire:click="closeImport"></button></div>
                    <div class="modal-body">
                        @if($importReport)
                            <div class="alert {{ $importReport['created'] > 0 ? 'alert-success' : 'alert-warning' }}">تم استيراد <strong>{{ $importReport['created'] }}</strong> سؤال.</div>
                            @if(count($importReport['errors']) > 0)
                                <p class="fw-bold text-danger mb-1">صفوف لم تُستورد ({{ count($importReport['errors']) }}):</p>
                                <ul class="small text-danger mb-0" style="max-height: 14rem; overflow:auto">
                                    @foreach($importReport['errors'] as $error)<li>{{ $error }}</li>@endforeach
                                </ul>
                            @endif
                        @else
                            <ol class="small text-muted ps-3">
                                <li>حمّل القالب واملأ سؤالًا في كل صف.</li>
                                <li>لأسئلة الاختيار: اكتب رقم الإجابة الصحيحة (1، 2، 3...).</li>
                                <li>لأسئلة الصح والخطأ: اكتب "صح وخطأ" في النوع، و"صح" أو "خطأ" في الإجابة.</li>
                            </ol>
                            <a href="{{ route('instructor.courses.questions.template', $course) }}" class="btn btn-label-primary w-100 mb-3"><i class="ti tabler-download"></i> تحميل القالب</a>
                            <input type="file" class="form-control @error('sheet') is-invalid @enderror" accept=".xlsx,.csv" wire:model="sheet">
                            @error('sheet')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div wire:loading wire:target="sheet" class="small text-muted mt-1"><span class="spinner-border spinner-border-sm"></span> جاري رفع الملف...</div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" wire:click="closeImport">إغلاق</button>
                        @unless($importReport)
                            <button type="button" class="btn btn-primary" wire:click="import" wire:loading.attr="disabled" wire:target="import,sheet">
                                <span wire:loading.remove wire:target="import">استيراد</span>
                                <span wire:loading wire:target="import"><span class="spinner-border spinner-border-sm"></span> جاري الاستيراد...</span>
                            </button>
                        @endunless
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
