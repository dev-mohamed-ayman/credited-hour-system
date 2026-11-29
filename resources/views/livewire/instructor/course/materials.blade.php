<div>
    @include('livewire.instructor.partials.course-header')

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <p class="text-muted mb-0">{{ $materialsCount }} ملف · {{ $studentsCount }} طالب مسجل</p>
        @if($isCurrentTerm)
            <div class="d-flex gap-2 flex-wrap">
                <button type="button" class="btn btn-label-secondary btn-icon-text" wire:click="$set('showImporter', true)"><i class="ti tabler-copy"></i> استيراد من ترم سابق</button>
                <button type="button" class="btn btn-primary btn-icon-text" wire:click="$toggle('showUploader')"><i class="ti tabler-upload"></i> رفع ملفات</button>
            </div>
        @endif
    </div>

    @if($showUploader && $isCurrentTerm)
        <div class="pf-card mb-4" x-data="{ uploading: false, progress: 0 }"
             x-on:livewire-upload-start="uploading = true; progress = 0"
             x-on:livewire-upload-finish="uploading = false"
             x-on:livewire-upload-cancel="uploading = false"
             x-on:livewire-upload-error="uploading = false; window.toast('error', 'فشل رفع الملف، تأكد من حجمه واتصالك ثم حاول مرة أخرى')"
             x-on:livewire-upload-progress="progress = $event.detail.progress">
            <div class="pf-card__head"><h2><i class="ti tabler-upload"></i> رفع ملفات PDF</h2></div>
            <div class="pf-card__body">
                <label class="d-block border border-2 border-dashed rounded-4 text-center p-5 mb-3 cursor-pointer" style="border-style: dashed !important; background: var(--pf-green-soft)">
                    <input type="file" class="d-none" accept="application/pdf,.pdf" multiple wire:model="uploads">
                    <i class="ti tabler-file-upload d-block mb-2" style="font-size: 2.75rem; color: var(--pf-green)"></i>
                    <span class="fw-bold d-block">اضغط لاختيار ملفات PDF</span>
                    <small class="text-muted">حتى 10 ملفات · 50 ميجابايت كحد أقصى للملف</small>
                </label>

                <div x-show="uploading" class="mb-3">
                    <div class="d-flex justify-content-between small mb-1"><span>جاري الرفع...</span><span x-text="progress + '%'"></span></div>
                    <div class="progress" style="height: 8px"><div class="progress-bar" :style="`width: ${progress}%`"></div></div>
                </div>

                @error('uploads')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror

                @if(count($uploads) > 0)
                    <div class="d-grid gap-2 mb-3">
                        @foreach($uploads as $index => $file)
                            <div class="border rounded-3 p-2 d-flex align-items-center gap-2" wire:key="upload-{{ $index }}">
                                <i class="ti tabler-file-type-pdf text-danger fs-3"></i>
                                <div class="flex-grow-1">
                                    <input type="text" class="form-control form-control-sm @error('uploadTitles.'.$index) is-invalid @enderror" wire:model="uploadTitles.{{ $index }}" placeholder="عنوان الملف">
                                    <small class="text-muted">{{ $file->getClientOriginalName() }} · {{ number_format($file->getSize() / 1048576, 1) }} MB</small>
                                    @error('uploads.'.$index)<div class="text-danger small">{{ $message }}</div>@enderror
                                    @error('uploadTitles.'.$index)<div class="text-danger small">{{ $message }}</div>@enderror
                                </div>
                                <button type="button" class="btn btn-sm btn-icon btn-text-danger" wire:click="removeUpload({{ $index }})" aria-label="إزالة"><i class="ti tabler-x"></i></button>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">القسم / الأسبوع <small class="text-muted">(لتجميع الملفات)</small></label>
                        <input type="text" class="form-control" wire:model="uploadSection" list="materialSections" placeholder="مثال: الأسبوع الأول">
                        <datalist id="materialSections">
                            @foreach($sectionNames as $sectionName)<option value="{{ $sectionName }}">@endforeach
                        </datalist>
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" id="uploadPublished" wire:model="uploadPublished">
                            <label class="form-check-label" for="uploadPublished">نشر للطلاب فورًا</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">وصف <small class="text-muted">(اختياري)</small></label>
                        <textarea class="form-control" rows="2" wire:model="uploadDescription"></textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-label-secondary" wire:click="$set('showUploader', false)">إلغاء</button>
                    <button type="button" class="btn btn-primary" wire:click="save" wire:loading.attr="disabled" wire:target="save,uploads" :disabled="uploading">
                        <span wire:loading.remove wire:target="save"><i class="ti tabler-device-floppy"></i> حفظ ونشر</span>
                        <span wire:loading wire:target="save"><span class="spinner-border spinner-border-sm"></span> جاري الحفظ...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    @forelse($sections as $sectionTitle => $items)
        <section class="pf-card mb-3" wire:key="instructor-section-{{ md5($sectionTitle) }}">
            <div class="pf-card__head">
                <h2><i class="ti tabler-folder"></i> {{ $sectionTitle }}</h2>
                <span class="text-muted small">{{ $items->count() }} ملف</span>
            </div>
            <ul class="pf-list" x-data x-init="
                @if($isCurrentTerm)
                if (window.Sortable) {
                    Sortable.create($el, { handle: '.pf-drag', animation: 150, onEnd: () => {
                        const ids = [...document.querySelectorAll('[data-material-id]')].map((el) => el.dataset.materialId);
                        $wire.reorder(ids);
                    }});
                }
                @endif">
                @foreach($items as $material)
                    <li class="pf-list__item" data-material-id="{{ $material->id }}" wire:key="instructor-material-{{ $material->id }}">
                        @if($isCurrentTerm)<span class="pf-drag text-muted" style="cursor: grab" title="اسحب لإعادة الترتيب"><i class="ti tabler-grip-vertical fs-4"></i></span>@endif
                        <span class="pf-list__icon pf-list__icon--pdf"><i class="ti tabler-file-type-pdf"></i></span>
                        <div class="pf-list__main">
                            <p class="pf-list__title">
                                {{ $material->title }}
                                @unless($material->is_published)<span class="badge bg-label-secondary ms-1">مخفي</span>@endunless
                            </p>
                            <p class="pf-list__sub">
                                <span>{{ $material->humanSize() }}</span>
                                <span>{{ arDate($material->created_at, 'j F Y') }}</span>
                                <span title="سياسة التحميل يحددها الأدمن"><i class="ti {{ $material->isDownloadable() ? 'tabler-download text-success' : 'tabler-lock' }}"></i> {{ $material->isDownloadable() ? 'مسموح بالتحميل' : 'عرض فقط' }}</span>
                                <button type="button" class="btn btn-link btn-sm p-0" wire:click="showViewers({{ $material->id }})"><i class="ti tabler-eye"></i> {{ $material->views_count }} / {{ $studentsCount }} شاهدوا</button>
                            </p>
                        </div>
                        <div class="pf-list__actions">
                            <a href="{{ route('instructor.materials.file', $material) }}" target="_blank" class="btn btn-sm btn-icon btn-label-secondary" title="معاينة"><i class="ti tabler-external-link"></i></a>
                            @if($isCurrentTerm)
                                <button type="button" class="btn btn-sm btn-icon {{ $material->is_published ? 'btn-label-success' : 'btn-label-secondary' }}" wire:click="togglePublished({{ $material->id }})" title="{{ $material->is_published ? 'إخفاء عن الطلاب' : 'نشر للطلاب' }}"><i class="ti {{ $material->is_published ? 'tabler-eye' : 'tabler-eye-off' }}"></i></button>
                                <button type="button" class="btn btn-sm btn-icon btn-label-primary" wire:click="edit({{ $material->id }})" title="تعديل"><i class="ti tabler-edit"></i></button>
                                <button type="button" class="btn btn-sm btn-icon btn-label-danger" title="حذف"
                                        onclick="confirmAction('حذف الملف', 'سيتم حذف الملف نهائيًا من المنصة. متابعة؟', () => @this.call('delete', {{ $material->id }}))"><i class="ti tabler-trash"></i></button>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <div class="pf-card">
            <div class="pf-empty">
                <div class="pf-empty__icon"><i class="ti tabler-folder-open"></i></div>
                <h3>لم ترفع أي محتوى بعد</h3>
                <p>ارفع ملفات PDF للمحاضرات والمذكرات وستظهر لطلابك فورًا داخل المنصة بشكل محمي.</p>
                @if($isCurrentTerm)<button type="button" class="btn btn-primary mt-3" wire:click="$set('showUploader', true)"><i class="ti tabler-upload"></i> رفع أول ملف</button>@endif
            </div>
        </div>
    @endforelse

    @if($editingId)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,.45)">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" wire:submit="update">
                    <div class="modal-header"><h5 class="modal-title">تعديل الملف</h5><button type="button" class="btn-close" wire:click="$set('editingId', null)"></button></div>
                    <div class="modal-body d-grid gap-3">
                        <div>
                            <label class="form-label">العنوان</label>
                            <input type="text" class="form-control @error('editTitle') is-invalid @enderror" wire:model="editTitle">
                            @error('editTitle')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="form-label">القسم / الأسبوع</label>
                            <input type="text" class="form-control" wire:model="editSection" list="materialSections">
                        </div>
                        <div>
                            <label class="form-label">الوصف</label>
                            <textarea class="form-control" rows="3" wire:model="editDescription"></textarea>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="editPublished" wire:model="editPublished">
                            <label class="form-check-label" for="editPublished">ظاهر للطلاب</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" wire:click="$set('editingId', null)">إلغاء</button>
                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">حفظ</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if($viewersMaterial)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,.45)">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title">مشاهدات: {{ $viewersMaterial->title }}</h5><button type="button" class="btn-close" wire:click="closeViewers"></button></div>
                    <div class="modal-body">
                        <div class="row g-4">
                            <div class="col-md-6">
                                <h6 class="fw-bold text-success"><i class="ti tabler-eye"></i> شاهدوا ({{ $viewers->count() }})</h6>
                                <ul class="list-unstyled small mb-0">
                                    @forelse($viewers as $view)
                                        <li class="border-bottom py-2 d-flex justify-content-between gap-2">
                                            <span>{{ $view->student?->name }} <span class="text-muted">({{ $view->student?->username }})</span></span>
                                            <span class="text-muted text-nowrap">{{ $view->views_count }}×@if($view->downloads_count) · ⬇{{ $view->downloads_count }}@endif</span>
                                        </li>
                                    @empty
                                        <li class="text-muted">لا أحد بعد</li>
                                    @endforelse
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6 class="fw-bold text-danger"><i class="ti tabler-eye-off"></i> لم يشاهدوا ({{ $notViewed->count() }})</h6>
                                <ul class="list-unstyled small mb-0">
                                    @forelse($notViewed as $student)
                                        <li class="border-bottom py-2">{{ $student->name }} <span class="text-muted">({{ $student->username }})</span></li>
                                    @empty
                                        <li class="text-muted">الكل شاهد الملف 👏</li>
                                    @endforelse
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if($showImporter)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,.45)">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title">استيراد محتوى من ترم سابق</h5><button type="button" class="btn-close" wire:click="$set('showImporter', false)"></button></div>
                    <div class="modal-body">
                        @forelse($importable->groupBy(fn ($material) => $material->semester->label().' '.$material->year?->year) as $termLabel => $items)
                            <h6 class="fw-bold mt-2">{{ $termLabel }}</h6>
                            @foreach($items as $material)
                                <label class="d-flex align-items-center gap-2 border rounded-3 p-2 mb-2 cursor-pointer" wire:key="import-{{ $material->id }}">
                                    <input type="checkbox" class="form-check-input mt-0" value="{{ $material->id }}" wire:model="importIds">
                                    <i class="ti tabler-file-type-pdf text-danger"></i>
                                    <span class="flex-grow-1">{{ $material->title }}</span>
                                    <small class="text-muted">{{ $material->section_title }}</small>
                                </label>
                            @endforeach
                        @empty
                            <p class="text-muted text-center py-4 mb-0">لا يوجد محتوى في ترمات سابقة لهذه المادة.</p>
                        @endforelse
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" wire:click="$set('showImporter', false)">إلغاء</button>
                        <button type="button" class="btn btn-primary" wire:click="import" wire:loading.attr="disabled" @disabled($importable->isEmpty())>استيراد المحدد</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

@push('vendor-scripts')
    <script src="{{ asset('assets/vendor/libs/sortablejs/sortable.js') }}"></script>
@endpush
