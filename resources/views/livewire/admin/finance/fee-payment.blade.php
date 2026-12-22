<div>
    <h4 class="fw-bold py-3 mb-4">
        <span class="text-muted fw-light">المالية /</span> سداد الحافظة
    </h4>

    <div class="row">
        @if(!$currentOpenDay)
            <div class="col-md-12 mb-4">
                <div class="alert alert-danger">
                    <i class="ti tabler-alert-circle me-2"></i>
                    لا يمكن السداد حالياً، لا يوجد يوم مفتوح. يرجى فتح يوم من صفحة <a href="{{ route('admin.finance.daily-payments') }}" class="alert-link">اليوميات المالية</a>.
                </div>
            </div>
        @endif
        
        {{-- Search Card --}}
        <div class="col-md-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <form wire:submit.prevent="searchTicket">
                        <div class="row align-items-end g-3">
                            <div class="col-md-8">
                                <label class="form-label" for="ticketNumber">رقم الحافظة</label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="ti tabler-search"></i></span>
                                    <input type="text" wire:model="ticketNumber" id="ticketNumber" class="form-control"
                                        placeholder="أدخل رقم الحافظة هنا..." autofocus>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="ti tabler-search me-1"></i> بحث عن الحافظة
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        @if($showForm && count($tickets) > 0)
            @php
                $firstTicket = $tickets[0];
                $hasRegistrationFees = collect($tickets)
                    ->filter(fn($t) => in_array($t->id, $selectedTickets) && $t->status !== 'paid')
                    ->contains(fn($t) => $t->fee_type === 'registration');
            @endphp
            <div class="col-md-12">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">تفاصيل الحوافظ والسداد</h5>
                        <span class="badge bg-label-info">{{ count($tickets) }} حافظة</span>
                    </div>
                    <div class="card-body">
                        @php
                            $selectedAmount = collect($tickets)
                                ->filter(fn($t) => in_array($t->id, $selectedTickets) && $t->status !== 'paid')
                                ->sum('amount');
                        @endphp
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <p><strong>اسم الطالب:</strong> {{ $firstTicket->student->name }}</p>
                                <p><strong>كود الطالب:</strong> {{ $firstTicket->student->username }}</p>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <h4 class="text-primary"><strong>المبلغ المحدد:</strong> {{ number_format($selectedAmount, 2) }} ج.م</h4>
                            </div>
                        </div>

                        <table class="table table-bordered mb-4">
                            <thead>
                                <tr>
                                    <th>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" wire:model.live="selectAll" id="selectAllTickets">
                                            <label class="form-check-label" for="selectAllTickets">
                                                تحديد الكل
                                            </label>
                                        </div>
                                    </th>
                                    <th>رقم الحافظة</th>
                                    <th>نوع الرسوم</th>
                                    <th>السنة/الترم</th>
                                    <th>المبلغ</th>
                                    <th>الحالة</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($tickets as $ticket)
                                    <tr>
                                        <td>
                                            @if($ticket->status !== 'paid')
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" wire:model.live="selectedTickets" value="{{ $ticket->id }}" id="ticket-{{ $ticket->id }}">
                                                </div>
                                            @endif
                                        </td>
                                        <td>{{ $ticket->ticket_number }}</td>
                                        <td>{{ $ticket->fee_name ?? match($ticket->fee_type) {
                                            'additional' => 'رسوم إضافية',
                                            'military_education' => 'مصاريف التربية العسكرية',
                                            'other' => 'مصاريف أخرى',
                                            default => 'رسوم تسجيل',
                                        } }}</td>
                                        <td>
                                            @if($ticket->year)
                                                <span class="badge bg-label-primary">{{ $ticket->year->year }}</span>
                                            @endif
                                            @if($ticket->semester)
                                                <span class="badge bg-label-info">{{ $ticket->semester->label() }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="fw-bold">{{ number_format($ticket->amount, 2) }} ج.م</span>
                                            @if($ticket->hasDiscount())
                                                <div class="small text-muted">
                                                    <div>أصلي: {{ number_format($ticket->grossAmount(), 2) }}</div>
                                                    <div class="text-success">خصم: {{ number_format((float) $ticket->discount_amount, 2) }}</div>
                                                </div>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge {{ $ticket->status === 'paid' ? 'bg-success' : 'bg-warning' }}">
                                                {{ $ticket->status === 'paid' ? 'مدفوع' : 'غير مدفوع' }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <hr class="my-4">

                        <form wire:submit.prevent="confirmPayment">
                            <div class="row g-3">
                                @if($hasRegistrationFees)
                                    <div class="col-md-6">
                                        <label class="form-label">رقم الإيصال الوزاري</label>
                                        <input type="text" class="form-control bg-light" value="{{ $ministerialReceiptNumber }}" disabled>
                                        <small class="text-muted">يتم التوليد تلقائياً من الإعدادات</small>
                                    </div>
                                @endif

                                <div class="col-md-{{ $hasRegistrationFees ? '6' : '12' }}">
                                    <label class="form-label">نوع السداد</label>
                                    <select wire:model.live="paymentMethod" class="form-select">
                                        <option value="cash">كاش</option>
                                        <option value="credit">فيزا (كريديت)</option>
                                        <option value="both">كاش وفيزا معاً</option>
                                    </select>
                                </div>

                                @if($paymentMethod === 'both')
                                    <div class="col-12" wire:key="payment-split-{{ $selectedAmount }}"
                                        x-data="{
                                            total: {{ round((float) $selectedAmount, 2) }},
                                            cash: $wire.entangle('cashAmount'),
                                            get cashValue() { const value = parseFloat(this.cash); return isNaN(value) ? 0 : value; },
                                            get credit() { return Math.round((this.total - this.cashValue) * 100) / 100; },
                                            get isValid() { return this.cashValue > 0 && this.credit > 0; },
                                            format(value) { return value.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
                                        }">
                                        <div class="border rounded p-3 bg-lighter">
                                            <div class="row g-3 align-items-end">
                                                <div class="col-md-4">
                                                    <label class="form-label">إجمالي المطلوب سداده</label>
                                                    <div class="form-control bg-light fw-bold" x-text="format(total) + ' ج.م'"></div>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label" for="cashAmount">
                                                        <i class="ti tabler-cash me-1 text-success"></i> المدفوع كاش <span class="text-danger">*</span>
                                                    </label>
                                                    <div class="input-group">
                                                        <input type="number" id="cashAmount" x-model="cash" step="0.01" min="0.01" max="{{ $selectedAmount }}"
                                                            class="form-control @error('cashAmount') is-invalid @enderror" placeholder="مثال: 2000" dir="ltr">
                                                        <span class="input-group-text">ج.م</span>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">
                                                        <i class="ti tabler-credit-card me-1 text-primary"></i> المدفوع فيزا (تلقائي)
                                                    </label>
                                                    <div class="form-control fw-bold" :class="isValid ? 'bg-label-primary' : 'bg-label-danger'"
                                                        x-text="format(Math.max(credit, 0)) + ' ج.م'"></div>
                                                </div>
                                            </div>

                                            @error('cashAmount')
                                                <div class="text-danger small mt-2">{{ $message }}</div>
                                            @enderror

                                            <div class="small mt-2" x-show="cash !== null && cash !== ''" x-cloak>
                                                <template x-if="isValid">
                                                    <span class="text-success">
                                                        <i class="ti tabler-circle-check me-1"></i>
                                                        هيتدفع <strong x-text="format(cashValue)"></strong> كاش و <strong x-text="format(credit)"></strong> فيزا = <strong x-text="format(total)"></strong> ج.م
                                                    </span>
                                                </template>
                                                <template x-if="!isValid">
                                                    <span class="text-danger">
                                                        <i class="ti tabler-alert-circle me-1"></i>
                                                        المبلغ الكاش لازم يكون أكبر من صفر وأقل من الإجمالي.
                                                    </span>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div class="col-12">
                                        <div class="alert {{ $paymentMethod === 'credit' ? 'alert-primary' : 'alert-success' }} mb-0 py-2">
                                            هيتدفع المبلغ كله ({{ number_format($selectedAmount, 2) }} ج.م)
                                            {{ $paymentMethod === 'credit' ? 'فيزا' : 'كاش' }}.
                                        </div>
                                    </div>
                                @endif

                                @if($paymentMethod !== 'cash')
                                    <div class="col-md-6">
                                        <label class="form-label">آخر 4 أرقام من الفيزا</label>
                                        <input type="text" wire:model="visaLastFour" class="form-control" maxlength="4" inputmode="numeric" placeholder="مثال: 1234" dir="ltr">
                                        @error('visaLastFour') <span class="text-danger small">{{ $message }}</span> @enderror
                                    </div>
                                @endif

                                <div class="col-12 mt-4">
                                    <button type="submit" class="btn btn-success w-100">
                                        <i class="ti tabler-check me-1"></i> تأكيد سداد {{ count($tickets) }} حافظة
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
