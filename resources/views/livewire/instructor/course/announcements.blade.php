<div>
    @include('livewire.instructor.partials.course-header')

    <div class="row g-4">
        @if($isCurrentTerm)
            <div class="col-lg-5">
                <form class="pf-card" wire:submit="send" style="position: sticky; top: 5.5rem">
                    <div class="pf-card__head"><h2><i class="ti tabler-speakerphone"></i> إعلان جديد</h2></div>
                    <div class="pf-card__body d-grid gap-3">
                        <p class="small text-muted mb-0"><i class="ti tabler-info-circle"></i> يصل الإعلان فورًا لـ <strong>{{ $studentsCount }}</strong> طالب مسجل في المادة: داخل المنصة، وكإشعار على موبايل من فعّل الإشعارات.</p>
                        <div>
                            <label class="form-label" for="announcementTitle">العنوان</label>
                            <input type="text" id="announcementTitle" class="form-control @error('title') is-invalid @enderror" wire:model="title" maxlength="120" placeholder="مثال: تأجيل محاضرة الأحد">
                            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="form-label" for="announcementBody">نص الإعلان</label>
                            <textarea id="announcementBody" rows="5" class="form-control @error('body') is-invalid @enderror" wire:model="body" maxlength="1000"></textarea>
                            @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="send" @disabled($studentsCount === 0)>
                            <span wire:loading.remove wire:target="send"><i class="ti tabler-send"></i> إرسال للطلاب</span>
                            <span wire:loading wire:target="send"><span class="spinner-border spinner-border-sm"></span> جاري الإرسال...</span>
                        </button>
                    </div>
                </form>
            </div>
        @endif

        <div class="{{ $isCurrentTerm ? 'col-lg-7' : 'col-12' }}">
            <h2 class="pf-section-title"><i class="ti tabler-history"></i> الإعلانات المرسلة</h2>
            @forelse($announcements as $announcement)
                <div class="pf-card mb-3" wire:key="announcement-{{ $announcement->id }}">
                    <div class="pf-card__body">
                        <div class="d-flex justify-content-between gap-2 mb-1">
                            <strong>{{ $announcement->title }}</strong>
                            <small class="text-muted text-nowrap">{{ arDate($announcement->created_at, 'j F g:i A') }}</small>
                        </div>
                        <p class="mb-2 text-muted" style="white-space: pre-line">{{ $announcement->body }}</p>
                        <span class="pf-chip pf-chip--muted"><i class="ti tabler-users"></i> وصل لـ {{ $announcement->recipients_count }} طالب</span>
                    </div>
                </div>
            @empty
                <div class="pf-card">
                    <div class="pf-empty">
                        <div class="pf-empty__icon"><i class="ti tabler-speakerphone"></i></div>
                        <h3>لم ترسل إعلانات بعد</h3>
                        <p>أرسل تنبيهًا سريعًا لطلاب المادة: تأجيل محاضرة، تذكير بموعد، أو أي ملاحظة مهمة.</p>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</div>
