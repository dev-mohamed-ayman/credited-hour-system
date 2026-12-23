<div>
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="mb-0 fw-bold text-heading">محتوى المواد على المنصة</h4>
            <p class="mb-0 text-muted small">تحكم في السماح للطلاب بتحميل ملفات كل مادة أو الاكتفاء بالعرض المحمي داخل المنصة.</p>
        </div>
        <select wire:model.live="termKey" class="form-select w-auto">
            @foreach($terms as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="card mb-4">
        <div class="card-body row g-3">
            <div class="col-md-6"><input type="text" class="form-control" wire:model.live.debounce.300ms="search" placeholder="بحث بكود أو اسم المادة"></div>
            <div class="col-md-6">
                <select class="form-select" wire:model.live="specialization_id">
                    <option value="">كل التخصصات</option>
                    @foreach($specializations as $specialization)<option value="{{ $specialization->id }}">{{ $specialization->name }}</option>@endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="alert alert-info d-flex gap-2 small">
        <i class="ti tabler-info-circle"></i>
        <span><strong>سماح المادة</strong> هو الإعداد الافتراضي لكل ملفاتها، ويمكن استثناء ملف معيّن (مسموح دائمًا / عرض فقط). في وضع "عرض فقط" تُعرض الملفات داخل المنصة بعلامة مائية باسم الطالب وكوده بدون زر تحميل.</span>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>المادة</th>
                        <th class="text-center">الملفات</th>
                        <th class="text-center">السماح بالتحميل</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($courses as $course)
                        @php($count = $counts->get($course->id))
                        <tr wire:key="admin-material-course-{{ $course->id }}">
                            <td>
                                <span class="badge bg-label-primary me-1">{{ $course->code }}</span> <span class="fw-medium">{{ $course->name }}</span>
                                <div class="small text-muted">{{ $course->specialization?->name }}{{ $course->level ? ' · '.$course->level->name : '' }}</div>
                            </td>
                            <td class="text-center">{{ $count->published ?? 0 }} <small class="text-muted">/ {{ $count->total ?? 0 }}</small></td>
                            <td class="text-center">
                                @can('learning_platform.manage_downloads')
                                    <div class="form-check form-switch d-inline-flex align-items-center gap-2 mb-0">
                                        <input class="form-check-input" type="checkbox" role="switch" @checked($course->allow_material_downloads) wire:click="toggleCourseDownloads({{ $course->id }})" wire:loading.attr="disabled">
                                        <small class="{{ $course->allow_material_downloads ? 'text-success' : 'text-muted' }}">{{ $course->allow_material_downloads ? 'مسموح' : 'عرض فقط' }}</small>
                                    </div>
                                @else
                                    <span class="badge {{ $course->allow_material_downloads ? 'bg-label-success' : 'bg-label-secondary' }}">{{ $course->allow_material_downloads ? 'مسموح' : 'عرض فقط' }}</span>
                                @endcan
                            </td>
                            <td class="text-end">
                                @if(($count->total ?? 0) > 0)
                                    <button class="btn btn-sm btn-label-secondary" wire:click="toggle({{ $course->id }})">
                                        <i class="ti {{ $expandedCourse === (string) $course->id ? 'tabler-chevron-up' : 'tabler-chevron-down' }}"></i> الملفات
                                    </button>
                                @endif
                            </td>
                        </tr>
                        @if($expandedCourse === (string) $course->id)
                            <tr wire:key="admin-material-files-{{ $course->id }}">
                                <td colspan="4" class="bg-lighter p-3">
                                    @foreach($expandedMaterials as $material)
                                        <div class="d-flex flex-wrap align-items-center gap-2 border rounded bg-white p-2 mb-2">
                                            <i class="ti tabler-file-type-pdf text-danger fs-4"></i>
                                            <div class="flex-grow-1">
                                                <div class="fw-medium">{{ $material->title }} @unless($material->is_published)<span class="badge bg-label-secondary">مخفي</span>@endunless</div>
                                                <small class="text-muted">{{ $material->instructor?->displayName() }} · {{ $material->humanSize() }} · {{ $material->views_count }} طالب شاهد · {{ $material->created_at->format('Y-m-d') }}</small>
                                            </div>
                                            @can('learning_platform.manage_downloads')
                                                <select class="form-select form-select-sm w-auto" wire:change="setPolicy({{ $material->id }}, $event.target.value)">
                                                    @foreach($policies as $policy)
                                                        <option value="{{ $policy->value }}" @selected($material->download_policy === $policy)>{{ $policy->label() }}</option>
                                                    @endforeach
                                                </select>
                                            @endcan
                                            <span class="badge {{ $material->isDownloadable() ? 'bg-label-success' : 'bg-label-secondary' }}">{{ $material->isDownloadable() ? 'قابل للتحميل' : 'عرض فقط' }}</span>
                                            <a href="{{ route('platform.materials.preview', $material) }}" target="_blank" class="btn btn-sm btn-icon btn-label-primary" title="معاينة"><i class="ti tabler-eye"></i></a>
                                            @can('learning_platform.delete_materials')
                                                <button class="btn btn-sm btn-icon btn-label-danger" title="حذف" onclick="confirmAction('حذف الملف', 'سيتم حذف الملف نهائيًا من المنصة.', () => @this.call('delete', {{ $material->id }}))"><i class="ti tabler-trash"></i></button>
                                            @endcan
                                        </div>
                                    @endforeach
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-5">لا توجد مواد مطابقة</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
