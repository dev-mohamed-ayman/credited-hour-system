<div>
    @include('livewire.admin.reports.partials.report')

    @if ($editingStudentId)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,.5)">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <form wire:submit="saveEnlistment">
                        <div class="modal-header">
                            <h5 class="modal-title">بيانات التجنيد</h5>
                            <button type="button" class="btn-close" wire:click="cancelEdit"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="enlistment-status">موقف الطالب من التجنيد</label>
                                    <select id="enlistment-status" class="form-select @error('form.status') is-invalid @enderror" wire:model.live="form.status">
                                        <option value="">غير محدد</option>
                                        @foreach (\App\Enums\Student\EnlistmentStatus::cases() as $status)
                                            <option value="{{ $status->value }}">{{ $status->label() }}</option>
                                        @endforeach
                                    </select>
                                    @error('form.status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="enlistment-area">منطقة التجنيد</label>
                                    <input id="enlistment-area" type="text" class="form-control @error('form.recruitment_area') is-invalid @enderror" wire:model="form.recruitment_area">
                                    @error('form.recruitment_area') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-12"><span class="small fw-medium text-muted">رقم البطاقة العسكرية</span></div>
                                <div class="col-md-4">
                                    <label class="form-label" for="enlistment-year">سنة الميلاد</label>
                                    <input id="enlistment-year" type="text" inputmode="numeric" class="form-control @error('form.military_number_year') is-invalid @enderror" wire:model="form.military_number_year">
                                    @error('form.military_number_year') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="enlistment-center">كود المركز أو القسم</label>
                                    <input id="enlistment-center" type="text" class="form-control @error('form.military_number_center') is-invalid @enderror" wire:model="form.military_number_center">
                                    @error('form.military_number_center') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="enlistment-serial">رقم المسلسل</label>
                                    <input id="enlistment-serial" type="text" class="form-control @error('form.military_number_serial') is-invalid @enderror" wire:model="form.military_number_serial">
                                    @error('form.military_number_serial') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                @if (($form['status'] ?? '') === \App\Enums\Student\EnlistmentStatus::TEMPORARY_EXEMPTION->value)
                                    <div class="col-md-4">
                                        <label class="form-label" for="enlistment-decision">رقم القرار</label>
                                        <input id="enlistment-decision" type="text" class="form-control @error('form.decision_number') is-invalid @enderror" wire:model="form.decision_number">
                                        @error('form.decision_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="enlistment-decision-date">تاريخ القرار</label>
                                        <input id="enlistment-decision-date" type="date" class="form-control @error('form.decision_date') is-invalid @enderror" wire:model="form.decision_date">
                                        @error('form.decision_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="enlistment-expiry">تاريخ انتهاء الإعفاء</label>
                                        <input id="enlistment-expiry" type="date" class="form-control @error('form.exemption_expiry_date') is-invalid @enderror" wire:model="form.exemption_expiry_date">
                                        @error('form.exemption_expiry_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                @endif

                                <div class="col-12">
                                    <label class="form-label" for="enlistment-notes">ملاحظات</label>
                                    <textarea id="enlistment-notes" rows="2" class="form-control @error('form.notes') is-invalid @enderror" wire:model="form.notes"></textarea>
                                    @error('form.notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-label-secondary" wire:click="cancelEdit">إلغاء</button>
                            <button type="submit" class="btn btn-primary">
                                <span wire:loading wire:target="saveEnlistment" class="spinner-border spinner-border-sm me-1"></span>
                                حفظ
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
