<div>
    <div class="pf-page-head"><div><h1>تغيير كلمة المرور</h1><p>استخدم كلمة مرور قوية لا تقل عن 8 أحرف.</p></div></div>
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <form class="pf-card" wire:submit="updatePassword" x-data="{ show: false }">
                <div class="pf-card__body d-grid gap-3">
                    <div>
                        <label class="form-label">كلمة المرور الحالية</label>
                        <input :type="show ? 'text' : 'password'" wire:model="current_password" class="form-control @error('current_password') is-invalid @enderror" autocomplete="current-password">
                        @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="form-label">كلمة المرور الجديدة</label>
                        <input :type="show ? 'text' : 'password'" wire:model="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="form-label">تأكيد كلمة المرور الجديدة</label>
                        <input :type="show ? 'text' : 'password'" wire:model="password_confirmation" class="form-control" autocomplete="new-password">
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="showPasswords" x-model="show">
                        <label class="form-check-label" for="showPasswords">إظهار كلمات المرور</label>
                    </div>
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="updatePassword">
                        <span wire:loading.remove wire:target="updatePassword">حفظ كلمة المرور</span>
                        <span wire:loading wire:target="updatePassword"><span class="spinner-border spinner-border-sm"></span> جاري الحفظ...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
