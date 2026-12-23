<div>
    <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="mb-0 fw-bold text-heading">سحب الملفات</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb breadcrumb-style1 mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">الرئيسية</a></li>
                    <li class="breadcrumb-item active">سحب الملفات</li>
                </ol>
            </nav>
        </div>
        @can('student_withdrawals.create')
            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#createWithdrawalModal">
                <i class="ti tabler-file-export me-1"></i> سحب ملف طالب
            </button>
        @endcan
    </div>

    @if($pendingCount > 0)
        <div class="alert alert-warning d-flex align-items-center" role="alert">
            <i class="ti tabler-cash me-2"></i>
            <span>يوجد <strong>{{ $pendingCount }}</strong> طالب لهم مستحقات مالية في انتظار تأكيد الصرف.</span>
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="withdrawalSearch" class="form-label fw-bold">الطالب</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="ti tabler-search"></i></span>
                        <input type="text" wire:model.live.debounce.300ms="search" id="withdrawalSearch" class="form-control" placeholder="الاسم أو الكود أو الرقم القومي">
                    </div>
                </div>
                <div class="col-md-4">
                    <label for="withdrawalRefundStatus" class="form-label fw-bold">حالة المستحقات</label>
                    <select wire:model.live="refundStatus" id="withdrawalRefundStatus" class="form-select">
                        <option value="">الكل</option>
                        @foreach($statuses as $status)
                            <option value="{{ $status->value }}">{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="button" class="btn btn-label-secondary w-100" wire:click="clearFilters">مسح الفلاتر</button>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive text-nowrap">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        @if(in_array('student', $withdrawalColumns, true))
                        <th>الطالب</th>
                        @endif
                        @if(in_array('semester', $withdrawalColumns, true))
                        <th>الترم</th>
                        @endif
                        @if(in_array('withdrawn_at', $withdrawalColumns, true))
                        <th>تاريخ السحب</th>
                        @endif
                        @if(in_array('withdrawn_by', $withdrawalColumns, true))
                        <th>بواسطة</th>
                        @endif
                        @if(in_array('refund_amount', $withdrawalColumns, true))
                        <th class="text-center">المستحقات</th>
                        @endif
                        @if(in_array('status', $withdrawalColumns, true))
                        <th class="text-center">الحالة</th>
                        @endif
                        @if(in_array('refund_confirmation', $withdrawalColumns, true))
                        <th>تأكيد الصرف</th>
                        @endif
                        <th class="text-center">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse($withdrawals as $withdrawal)
                        <tr wire:key="withdrawal-{{ $withdrawal->id }}">
                            @if(in_array('student', $withdrawalColumns, true))
                            <td>
                                @if($withdrawal->student)
                                    <a href="{{ auth()->user()->can('student_profile.view') ? route('students.show', $withdrawal->student) : 'javascript:;' }}\" class="text-heading fw-medium">{{ $withdrawal->student->name }}</a>
                                    <small class="d-block text-muted">{{ $withdrawal->student->username }}</small>
                                @else
                                    —
                                @endif
                                @if($withdrawal->reason)
                                    <small class="d-block text-muted text-wrap" style="max-width: 240px">{{ $withdrawal->reason }}</small>
                                @endif
                            </td>
                            @endif
                            @if(in_array('semester', $withdrawalColumns, true))
                            <td>
                                {{ $withdrawal->year?->year ?? '—' }}
                                <small class="d-block text-muted">{{ $withdrawal->semester?->label() }}</small>
                            </td>
                            @endif
                            @if(in_array('withdrawn_at', $withdrawalColumns, true))
                            <td>{{ $withdrawal->created_at->format('Y-m-d h:i A') }}</td>
                            @endif
                            @if(in_array('withdrawn_by', $withdrawalColumns, true))
                            <td>{{ $withdrawal->createdBy?->name ?? '—' }}</td>
                            @endif
                            @if(in_array('refund_amount', $withdrawalColumns, true))
                            <td class="text-center fw-medium">
                                {{ number_format((float) ($withdrawal->isAwaitingRefund() ? $withdrawal->refund_amount : $withdrawal->refunded_amount), 2) }} ج.م
                            </td>
                            @endif
                            @if(in_array('status', $withdrawalColumns, true))
                            <td class="text-center">
                                <span class="badge {{ $withdrawal->refund_status->badgeClass() }}">{{ $withdrawal->refund_status->label() }}</span>
                            </td>
                            @endif
                            @if(in_array('refund_confirmation', $withdrawalColumns, true))
                            <td>
                                @if($withdrawal->confirmed_at)
                                    {{ $withdrawal->confirmedBy?->name ?? '—' }}
                                    <small class="d-block text-muted">{{ $withdrawal->confirmed_at->format('Y-m-d h:i A') }}</small>
                                    @if($withdrawal->confirmation_notes)
                                        <small class="d-block text-muted text-wrap" style="max-width: 200px">{{ $withdrawal->confirmation_notes }}</small>
                                    @endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            @endif
                            <td class="text-center">
                                @if($withdrawal->isAwaitingRefund())
                                    @can('student_withdrawals.confirm_refund')
                                        <button type="button" class="btn btn-sm btn-label-success" wire:click="startConfirm({{ $withdrawal->id }})"
                                                data-bs-toggle="modal" data-bs-target="#confirmRefundModal">
                                            <i class="ti tabler-cash me-1"></i> تأكيد الصرف
                                        </button>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($withdrawalColumns) + 1 }}" class="text-center py-5 text-muted">
                                <i class="ti tabler-file-export d-block mb-2" style="font-size: 3rem;"></i>
                                لا توجد طلبات سحب ملفات
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($withdrawals->hasPages())
            <div class="card-footer d-flex justify-content-center pb-0">{{ $withdrawals->links() }}</div>
        @endif
    </div>

    @can('student_withdrawals.create')
        <div class="modal fade" id="createWithdrawalModal" tabindex="-1" aria-hidden="true" wire:ignore.self>
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">سحب ملف طالب</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3 mb-4">
                            <div class="col-md-9">
                                <label for="withdrawalStudentCode" class="form-label fw-bold">كود الطالب</label>
                                <input type="text" wire:model="studentCode" wire:keydown.enter="searchStudent" id="withdrawalStudentCode" class="form-control @error('studentCode') is-invalid @enderror" placeholder="مثال: CS250001">
                                @error('studentCode') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="button" class="btn btn-label-primary w-100" wire:click="searchStudent" wire:loading.attr="disabled" wire:target="searchStudent">
                                    <i class="ti tabler-search me-1"></i> بحث
                                </button>
                            </div>
                        </div>

                        @if($student && $preview)
                            <div class="alert alert-primary mb-4" role="alert">
                                <strong>{{ $student->name }}</strong> ({{ $student->username }})
                                <div class="small">
                                    {{ $student->department?->specialization?->name ?? '—' }} — {{ $student->department?->name ?? '—' }} — {{ $student->level?->name ?? '—' }}
                                    — الحالة: {{ $student->status?->label() ?? '—' }}
                                </div>
                            </div>

                            <h6 class="fw-bold mb-2">ما سيحدث عند السحب</h6>
                            <ul class="list-group mb-4">
                                <li class="list-group-item d-flex justify-content-between">
                                    <span>حذف تسجيل الترم الحالي</span>
                                    <span>{{ $preview['registrations'] }} تسجيل / {{ $preview['courses'] }} مادة</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between">
                                    <span>استرداد رسوم التسجيل إلى المحفظة</span>
                                    <span>{{ number_format($preview['registration_refund'], 2) }} ج.م</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between">
                                    <span>إلغاء الحوافظ غير المدفوعة</span>
                                    <span>{{ $preview['cancelled_tickets'] }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between">
                                    <span>إخراج الطالب من لجان امتحانات الترم الحالي</span>
                                    <span>{{ $preview['exam_committees'] }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between">
                                    <span>إلغاء الخصومات النشطة وتغيير الحالة إلى «سحب ملف»</span>
                                    <i class="ti tabler-check text-success"></i>
                                </li>
                            </ul>

                            @if($preview['expected_refund'] > 0)
                                <div class="alert alert-warning mb-4">
                                    <i class="ti tabler-cash me-1"></i>
                                    للطالب مستحقات <strong>{{ number_format($preview['expected_refund'], 2) }} ج.م</strong>
                                    (رصيد المحفظة {{ number_format($preview['wallet_balance'], 2) }} + رسوم التسجيل المستردة).
                                    سيظل الطلب في انتظار تأكيد صرف المستحقات من صاحب الصلاحية.
                                </div>
                            @else
                                <div class="alert alert-success mb-4">
                                    <i class="ti tabler-circle-check me-1"></i> لا توجد مستحقات مالية للطالب، سيتم إغلاق الطلب مباشرة.
                                </div>
                            @endif

                            <label for="withdrawalReason" class="form-label fw-bold">سبب السحب <span class="text-muted fw-normal">(اختياري)</span></label>
                            <textarea wire:model="reason" id="withdrawalReason" rows="2" class="form-control @error('reason') is-invalid @enderror"></textarea>
                            @error('reason') <div class="invalid-feedback">{{ $message }}</div> @enderror

                            <div class="alert alert-danger mt-4 mb-0">
                                <i class="ti tabler-alert-triangle me-1"></i>
                                سحب الملف ينفذ فوراً ولا يمكن التراجع عنه. البيانات الأساسية والمحفظة والسجل الدراسي للترمات السابقة لن تتأثر.
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="button" class="btn btn-danger" wire:click="withdraw" wire:loading.attr="disabled" wire:target="withdraw"
                                wire:confirm="هل أنت متأكد من سحب ملف الطالب؟" @disabled(! $student)>
                            تأكيد سحب الملف
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endcan

    @can('student_withdrawals.confirm_refund')
        <div class="modal fade" id="confirmRefundModal" tabindex="-1" aria-hidden="true" wire:ignore.self>
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">تأكيد صرف المستحقات</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                    </div>
                    <div class="modal-body">
                        @if($confirming)
                            <p class="mb-2">الطالب: <strong>{{ $confirming->student?->name }}</strong> ({{ $confirming->student?->username }})</p>
                            <p class="mb-3">
                                المبلغ المستحق حالياً (رصيد المحفظة):
                                <strong class="text-success">{{ number_format((float) ($confirming->student?->wallet?->balance ?? 0), 2) }} ج.م</strong>
                            </p>
                            <div class="alert alert-info small">
                                بالتأكيد أنت تقر بأن الطالب استلم هذا المبلغ فعلاً. سيتم خصم المبلغ من المحفظة وتسجيل اسمك ووقت التأكيد.
                            </div>
                            <label for="confirmationNotes" class="form-label fw-bold">ملاحظات <span class="text-muted fw-normal">(اختياري — مثال: رقم إيصال الصرف)</span></label>
                            <textarea wire:model="confirmationNotes" id="confirmationNotes" rows="2" class="form-control @error('confirmationNotes') is-invalid @enderror"></textarea>
                            @error('confirmationNotes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        @else
                            <div class="text-center py-3 text-muted">جارٍ التحميل...</div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">لم يستلم بعد</button>
                        <button type="button" class="btn btn-success" wire:click="confirmRefund" wire:loading.attr="disabled" wire:target="confirmRefund" @disabled(! $confirming)>
                            تأكيد استلام الطالب للمبلغ
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endcan
</div>

@push('page-scripts')
<script>
    document.addEventListener('livewire:init', () => {
        Livewire.on('close-modal', (data) => {
            if (['createWithdrawalModal', 'confirmRefundModal'].includes(data.id)) {
                $('#' + data.id).modal('hide');
            }
        });
    });
</script>
@endpush
