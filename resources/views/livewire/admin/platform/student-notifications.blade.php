<div>
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="mb-0 fw-bold text-heading">إشعارات الطلاب</h4>
            <p class="mb-0 text-muted small">إرسال إشعار لمجموعة من الطلاب يظهر في منصة الطالب وعلى موبايلاتهم، ومتابعة كل الإعلانات المرسلة من الإدارة والدكاترة.</p>
        </div>
    </div>

    <div class="row g-4">
        @can('student_notifications.send')
            <div class="col-lg-5">
                <form class="card" wire:submit="send">
                    <div class="card-header"><h5 class="mb-0">إشعار جديد</h5></div>
                    <div class="card-body d-grid gap-3">
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" id="audienceFilters" value="filters" wire:model.live="audience">
                            <label class="btn btn-outline-primary" for="audienceFilters">حسب الفرقة / التخصص</label>
                            <input type="radio" class="btn-check" id="audienceCodes" value="codes" wire:model.live="audience">
                            <label class="btn btn-outline-primary" for="audienceCodes">أكواد طلاب محددة</label>
                        </div>

                        @if($audience === 'filters')
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <label class="form-label" for="levelId">الفرقة</label>
                                    <select id="levelId" class="form-select" wire:model.live="levelId">
                                        <option value="">الكل</option>
                                        @foreach($levels as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="specializationId">التخصص</label>
                                    <select id="specializationId" class="form-select" wire:model.live="specializationId">
                                        <option value="">الكل</option>
                                        @foreach($specializations as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="departmentId">الشعبة</label>
                                    <select id="departmentId" class="form-select" wire:model.live="departmentId">
                                        <option value="">الكل</option>
                                        @foreach($departments as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                                    </select>
                                </div>
                            </div>
                            <small class="text-muted">يُرسل للطلاب المقيدين فقط (بدون الخريجين والمفصولين والمنسحبين).</small>
                        @else
                            <div>
                                <label class="form-label" for="codes">أكواد الطلاب</label>
                                <textarea id="codes" rows="3" class="form-control @error('codes') is-invalid @enderror" wire:model.live.debounce.500ms="codes" placeholder="مفصولة بمسافة أو فاصلة أو سطر جديد"></textarea>
                                @error('codes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        @endif

                        <div class="alert {{ $previewCount > 0 ? 'alert-primary' : 'alert-warning' }} py-2 mb-0 d-flex align-items-center gap-2">
                            <i class="ti tabler-users"></i> سيصل الإشعار إلى <strong>{{ number_format($previewCount) }}</strong> طالب
                        </div>
                        @error('audience')<div class="text-danger small">{{ $message }}</div>@enderror

                        <div>
                            <label class="form-label" for="title">العنوان</label>
                            <input type="text" id="title" class="form-control @error('title') is-invalid @enderror" wire:model="title" maxlength="120">
                            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="form-label" for="body">النص</label>
                            <textarea id="body" rows="4" class="form-control @error('body') is-invalid @enderror" wire:model="body" maxlength="1000"></textarea>
                            @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="form-label" for="url">رابط عند الضغط <small class="text-muted">(اختياري — صفحة من منصة الطالب)</small></label>
                            <input type="url" id="url" dir="ltr" class="form-control @error('url') is-invalid @enderror" wire:model="url" placeholder="{{ route('student.exam-schedule') }}">
                            @error('url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button type="button" class="btn btn-primary" wire:loading.attr="disabled" wire:target="send" @disabled($previewCount === 0)
                                onclick="confirmAction('إرسال الإشعار؟', 'سيصل إلى {{ number_format($previewCount) }} طالب ولا يمكن التراجع.', () => @this.call('send'), false, 'إرسال')">
                            <span wire:loading.remove wire:target="send"><i class="ti tabler-send"></i> إرسال</span>
                            <span wire:loading wire:target="send"><span class="spinner-border spinner-border-sm"></span> جاري الإرسال...</span>
                        </button>
                    </div>
                </form>
            </div>
        @endcan

        <div class="@can('student_notifications.send') col-lg-7 @else col-12 @endcan">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">الإعلانات المرسلة</h5></div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light"><tr><th>الإعلان</th><th>من</th><th>إلى</th><th class="text-center">وصل لـ</th></tr></thead>
                        <tbody>
                            @forelse($history as $announcement)
                                <tr wire:key="announcement-{{ $announcement->id }}">
                                    <td>
                                        <span class="fw-medium">{{ $announcement->title }}</span>
                                        <div class="small text-muted">{{ \Illuminate\Support\Str::limit($announcement->body, 80) }}</div>
                                        <div class="small text-muted">{{ arDate($announcement->created_at, 'j F Y g:i A') }}</div>
                                    </td>
                                    <td class="small">{{ $announcement->senderName() }}</td>
                                    <td class="small">
                                        @if($announcement->course)<span class="badge bg-label-primary">{{ $announcement->course->code }}</span>@endif
                                        {{ $announcement->audience_label }}
                                    </td>
                                    <td class="text-center">{{ number_format($announcement->recipients_count) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">لا توجد إعلانات مرسلة بعد</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($history->hasPages())<div class="card-footer">{{ $history->links() }}</div>@endif
            </div>
        </div>
    </div>
</div>
