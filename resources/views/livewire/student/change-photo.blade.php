<div>
    <div class="row justify-content-center">
        <div class="col-12 col-lg-6">
            <div class="pf-card">
                <div class="pf-card__head">
                    <h2><i class="ti tabler-camera"></i> تغيير الصورة الشخصية</h2>
                </div>
                <div class="pf-card__body">
                    <form wire:submit="save">
                        <div class="text-center mb-4">
                            @if ($photo && $photo->isPreviewable())
                                <img src="{{ $photo->temporaryUrl() }}" alt="الصورة الجديدة" class="rounded-circle object-fit-cover border" width="140" height="140">
                            @elseif ($student->image)
                                <img src="{{ asset('storage/'.$student->image) }}" alt="{{ $student->name }}" class="rounded-circle object-fit-cover border" width="140" height="140">
                            @else
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-label-secondary" style="width: 140px; height: 140px">
                                    <i class="ti tabler-user fs-1"></i>
                                </span>
                            @endif
                        </div>

                        <div class="mb-3">
                            <label for="photo" class="form-label">اختر صورة جديدة</label>
                            <input type="file" id="photo" wire:model="photo" accept="image/jpeg,image/png,image/webp"
                                   class="form-control @error('photo') is-invalid @enderror">
                            <div class="form-text">JPG أو PNG أو WEBP بحد أقصى 1 ميجابايت.</div>
                            @error('photo')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div wire:loading wire:target="photo" class="small text-muted mb-2">جارٍ رفع الصورة...</div>

                        <button type="submit" class="btn btn-primary w-100" wire:loading.attr="disabled" wire:target="photo,save">
                            <i class="ti tabler-device-floppy me-1"></i> حفظ الصورة
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
