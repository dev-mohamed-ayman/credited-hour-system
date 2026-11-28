<div>
    <h4 class="fw-bold py-3 mb-4">
        <span class="text-muted fw-light">المالية /</span> إصدار حافظة مصاريف
    </h4>

    <div class="row">
        {{-- Search Card --}}
        <div class="col-md-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <form wire:submit.prevent="searchStudent">
                        <div class="row align-items-end g-3">
                            <div class="col-md-10">
                                <label class="form-label" for="studentCode">كود الطالب</label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="ti tabler-search"></i></span>
                                    <input type="text" wire:model="studentCode" id="studentCode" class="form-control"
                                        placeholder="أدخل كود الطالب هنا..." autofocus>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="ti tabler-search me-1"></i> بحث
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        @if($student)
            {{-- Student Info Card --}}
            <div class="col-md-12 mb-4">
                <div class="card bg-label-primary border-0 shadow-none">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-2 text-center">
                                @if($student->image)
                                    <img src="{{ asset('storage/' . $student->image) }}" class="rounded-circle img-fluid"
                                        style="width: 100px;">
                                @else
                                    <div class="avatar avatar-xl d-inline-block">
                                        <span class="avatar-initial rounded-circle bg-primary fs-2">
                                            {{ mb_substr($student->name, 0, 1) }}
                                        </span>
                                    </div>
                                @endif
                            </div>
                            <div class="col-md-10">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <small class="text-muted d-block">اسم الطالب</small>
                                        <span class="fw-bold text-heading fs-5">{{ $student->name }}</span>
                                    </div>
                                    <div class="col-md-2">
                                        <small class="text-muted d-block">الكود</small>
                                        <span class="fw-bold text-heading fs-5">{{ $student->username }}</span>
                                    </div>
                                    <div class="col-md-3">
                                        <small class="text-muted d-block">الفرقة</small>
                                        <span
                                            class="fw-bold text-heading fs-5">{{ $student->level?->name ?? 'غير محدد' }}</span>
                                    </div>
                                    <div class="col-md-3">
                                        <small class="text-muted d-block">التخصص / الشعبة</small>
                                        <span class="fw-bold text-heading fs-5">
                                            {{ $student->section?->department?->name }} / {{ $student->section?->name }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Fees Selection --}}
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">المصاريف المستحقة</h5>
                        <span class="badge bg-label-info">حدد المصاريف المراد إصدار حافظة لها</span>
                    </div>
                    <div class="card-body">
                        @php
                            $hasAutomaticFees = $additionalFees->isNotEmpty()
                                || $registrationFees->isNotEmpty()
                                || $militaryEducationFees->isNotEmpty();
                            $hasOtherFees = count($otherFees) > 0;
                            $hasSelectableFees = $hasAutomaticFees || $hasOtherFees;
                        @endphp

                        @if(!$hasSelectableFees)
                            <div class="alert alert-info text-center py-3 mb-4">
                                <i class="ti tabler-info-circle fs-4 mb-2"></i>
                                <p class="mb-0">لا توجد مصاريف مستحقة تلقائياً على هذا الطالب. يمكنك اختيار مصاريف من القوالب المتكررة أدناه.</p>
                            </div>
                        @endif

                        @if(!empty($discountSummaries))
                            @php
                                $grossTotal = array_sum(array_map(fn ($s) => (float) str_replace(',', '', $s['original']), $discountSummaries));
                                $discountTotal = array_sum(array_map(fn ($s) => (float) str_replace(',', '', $s['discount']), $discountSummaries));
                                $netTotal = array_sum(array_map(fn ($s) => (float) str_replace(',', '', $s['net']), $discountSummaries));
                            @endphp
                            <div class="alert alert-success d-flex flex-wrap gap-4 align-items-center py-2 mb-4">
                                <span><i class="ti tabler-badge-percent me-1"></i>خصومات مؤهلة على هذه المصاريف:</span>
                                <span>الإجمالي الأصلي: <strong>{{ number_format($grossTotal, 2) }}</strong> ج.م</span>
                                <span>إجمالي الخصومات: <strong>{{ number_format($discountTotal, 2) }}</strong> ج.م</span>
                                <span>الصافي المتوقع: <strong>{{ number_format($netTotal, 2) }}</strong> ج.م</span>
                            </div>
                        @endif

                        <form wire:submit.prevent="generateTickets">
                            {{-- Additional Fees Section --}}
                            @if($additionalFees->isNotEmpty() && in_array('administrative_fees', $issuanceSections, true))
                                    <div class="mb-4">
                                        <h6 class="text-uppercase text-muted small fw-bold mb-3">1. المصاريف الإدارية والإضافية</h6>
                                        <div class="table-responsive border rounded">
                                            <table class="table table-hover mb-0">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th width="50">#</th>
                                                        <th>اسم المصروف</th>
                                                        <th>السنة/الترم</th>
                                                        <th class="text-center">المبلغ</th>
                                                        <th width="100" class="text-center">تحديد</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($additionalFees as $fee)
                                                        <tr>
                                                            <td>{{ $loop->iteration }}</td>
                                                            <td>{{ $fee->name }}</td>
                                                            <td>
                                                                @if($fee->year)
                                                                    <span class="badge bg-label-primary">{{ $fee->year->year }}</span>
                                                                @endif
                                                                @if($fee->semester)
                                                                    <span class="badge bg-label-info">{{ $fee->semester->label() }}</span>
                                                                @endif
                                                            </td>
                                                            <td class="text-center fw-bold">{{ number_format($fee->amount, 2) }} ج.م
                                                                @php($summary = $discountSummaries['additional-' . $fee->id] ?? null)
                                                                @if($summary)
                                                                    <div class="small fw-normal">
                                                                        <span class="badge bg-label-success">خصم متاح</span>
                                                                        <span class="text-muted">خصم {{ $summary['discount'] }} ⇒ الصافي {{ $summary['net'] }}</span>
                                                                    </div>
                                                                @endif
                                                            </td>
                                                            <td class="text-center">
                                                                <input type="checkbox" wire:model="selectedFees"
                                                                    value="additional-{{ $fee->id }}" class="form-check-input">
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endif

                                {{-- Registration Fees Section --}}
                                @if($registrationFees->isNotEmpty() && in_array('registration_fees', $issuanceSections, true))
                                    <div class="mb-4">
                                        <h6 class="text-uppercase text-muted small fw-bold mb-3">2. مصاريف التسجيل الدراسي</h6>
                                        <div class="table-responsive border rounded">
                                            <table class="table table-hover mb-0">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th width="50">#</th>
                                                        <th>الوصف</th>
                                                        <th class="text-center">المبلغ</th>
                                                        <th width="100" class="text-center">تحديد</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($registrationFees as $fee)
                                                        <tr>
                                                            <td>{{ $loop->iteration }}</td>
                                                            <td>مصاريف التسجيل - {{ $student->level?->name }}</td>
                                                            <td class="text-center fw-bold">
                                                                {{ number_format($fee->total_student_payment, 2) }} ج.م
                                                                @php($summary = $discountSummaries['registration-' . $fee->id] ?? null)
                                                                @if($summary)
                                                                    <div class="small fw-normal">
                                                                        <span class="badge bg-label-success">خصم متاح</span>
                                                                        <span class="text-muted">خصم {{ $summary['discount'] }} ⇒ الصافي {{ $summary['net'] }}</span>
                                                                    </div>
                                                                @endif
                                                            </td>
                                                            <td class="text-center">
                                                                <input type="checkbox" wire:model="selectedFees"
                                                                    value="registration-{{ $fee->id }}" class="form-check-input">
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endif

                                {{-- Military Education Fees Section --}}
                                @if($militaryEducationFees->isNotEmpty() && in_array('military_fees', $issuanceSections, true))
                                    <div class="mb-4">
                                        <h6 class="text-uppercase text-muted small fw-bold mb-3">3. مصاريف التربية العسكرية</h6>
                                        <div class="table-responsive border rounded">
                                            <table class="table table-hover mb-0">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th width="50">#</th>
                                                        <th>اسم الدورة</th>
                                                        <th>السنة/الترم</th>
                                                        <th class="text-center">المبلغ</th>
                                                        <th width="100" class="text-center">تحديد</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($militaryEducationFees as $enrollment)
                                                        <tr>
                                                            <td>{{ $loop->iteration }}</td>
                                                            <td>{{ $enrollment->course->name }}</td>
                                                            <td>
                                                                @if($enrollment->year)
                                                                    <span class="badge bg-label-primary">{{ $enrollment->year->year }}</span>
                                                                @endif
                                                                @if($enrollment->semester)
                                                                    <span class="badge bg-label-info">{{ $enrollment->semester->label() }}</span>
                                                                @endif
                                                            </td>
                                                            <td class="text-center fw-bold">{{ number_format($enrollment->course->fee_amount, 2) }} ج.م
                                                                @php($militarySummary = $discountSummaries['military_education-' . $enrollment->id] ?? null)
                                                                @if($militarySummary)
                                                                    <div class="small fw-normal">
                                                                        <span class="badge bg-label-success">خصم متاح</span>
                                                                        <span class="text-muted">خصم {{ $militarySummary['discount'] }} ⇒ الصافي {{ $militarySummary['net'] }}</span>
                                                                    </div>
                                                                @endif
                                                            </td>
                                                            <td class="text-center">
                                                                <input type="checkbox" wire:model="selectedFees"
                                                                    value="military_education-{{ $enrollment->id }}" class="form-check-input">
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endif

                            {{-- Other Fees Section (from templates only) --}}
                            @if(!empty($feeTemplates) && in_array('other_fees', $issuanceSections, true))
                                <div class="mb-4">
                                    <h6 class="text-uppercase text-muted small fw-bold mb-3">
                                        {{ $hasAutomaticFees ? '4.' : '1.' }} مصاريف أخرى (من القوالب المتكررة)
                                    </h6>

                                    @can('fee_issuance.add_other_fee')
                                        <div class="row g-3 align-items-end mb-3">
                                            <div class="col-md-9">
                                                <label class="form-label">اختر من المصاريف المتكررة</label>
                                                <div class="input-group">
                                                    <span class="input-group-text"><i class="ti tabler-template"></i></span>
                                                    <select wire:model.live="selectedFeeTemplateId"
                                                            class="form-select">
                                                        <option value="">-- اختر مصروف من القائمة --</option>
                                                        @foreach($feeTemplates as $template)
                                                            <option value="{{ $template['id'] }}">
                                                                {{ $template['name'] }} - {{ number_format($template['amount'], 2) }} ج.م
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    @endcan

                                    @if($hasOtherFees)
                                        <div class="table-responsive border rounded">
                                            <table class="table table-hover mb-0">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th width="50">#</th>
                                                        <th>الوصف</th>
                                                        <th class="text-center">المبلغ</th>
                                                        <th width="100" class="text-center">تحديد</th>
                                                        <th width="80" class="text-center">حذف</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($otherFees as $fee)
                                                        <tr wire:key="other-fee-{{ $fee['id'] }}">
                                                            <td>{{ $loop->iteration }}</td>
                                                            <td>{{ $fee['name'] }}</td>
                                                            <td class="text-center fw-bold">{{ number_format($fee['amount'], 2) }} ج.م
                                                                @php($otherSummary = $discountSummaries['other-' . $fee['id']] ?? null)
                                                                @if($otherSummary)
                                                                    <div class="small fw-normal">
                                                                        <span class="badge bg-label-success">خصم متاح</span>
                                                                        <span class="text-muted">خصم {{ $otherSummary['discount'] }} ⇒ الصافي {{ $otherSummary['net'] }}</span>
                                                                    </div>
                                                                @endif
                                                            </td>
                                                            <td class="text-center">
                                                                <input type="checkbox" wire:model="selectedFees"
                                                                       value="other-{{ $fee['id'] }}" class="form-check-input" checked>
                                                            </td>
                                                            <td class="text-center">
                                                                @can('fee_issuance.remove_other_fee')
                                                                    <button type="button" wire:click="removeOtherFee('{{ $fee['id'] }}')"
                                                                            class="btn btn-sm btn-icon btn-label-danger" title="حذف">
                                                                        <i class="ti tabler-trash"></i>
                                                                    </button>
                                                                @endcan
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @else
                                        <div class="text-muted small">لم تتم إضافة مصاريف أخرى بعد. اختر من القائمة أعلاه.</div>
                                    @endif
                                </div>
                            @endif

                            <div class="mb-4">
                                <label for="notes" class="form-label">ملاحظات إضافية (تظهر في الوصل)</label>
                                <textarea wire:model="notes" id="notes" class="form-control" rows="2"
                                    placeholder="أدخل أي ملاحظات هنا..."></textarea>
                            </div>

                            <div class="d-flex justify-content-end gap-2">
                                <button type="button" wire:click="loadFees" class="btn btn-label-secondary">
                                    <i class="ti tabler-refresh me-1"></i> إعادة تحميل
                                </button>
                                @can('fee_issuance.issue')
                                    <button type="submit" class="btn btn-success px-5">
                                        <i class="ti tabler-printer me-1"></i> إصدار الحافظة والطباعة
                                    </button>
                                @endcan
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Pending Tickets Section --}}
            @if($pendingTickets && count($pendingTickets) > 0 && in_array('issued_tickets', $issuanceSections, true))
                <div class="col-md-12 mt-4">
                    <div class="card border-warning">
                        <div class="card-header bg-label-warning d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">الحافظات الصادرة (غير المدفوعة)</h5>
                            <span class="badge bg-warning text-dark">{{ count($pendingTickets) }} حافظة</span>
                        </div>
                        <div class="card-body pt-3">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover">
                                    <thead>
                                        <tr>
                                            @if(in_array('ticket_number', $ticketColumns, true))
                                            <th>رقم الحافظة</th>
                                            @endif
                                            @if(in_array('fee_type', $ticketColumns, true))
                                            <th>نوع الرسوم</th>
                                            @endif
                                            @if(in_array('term', $ticketColumns, true))
                                            <th>السنة/الترم</th>
                                            @endif
                                            @if(in_array('amount', $ticketColumns, true))
                                            <th>المبلغ</th>
                                            @endif
                                            @if(in_array('issued_at', $ticketColumns, true))
                                            <th>تاريخ الإصدار</th>
                                            @endif
                                            <th class="text-center">إجراءات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($pendingTickets as $ticket)
                                            <tr>
                                                @if(in_array('ticket_number', $ticketColumns, true))
                                                <td class="fw-bold">{{ $ticket->ticket_number }}</td>
                                                @endif
                                                @if(in_array('fee_type', $ticketColumns, true))
                                                <td>
                                                    @if($ticket->fee_type === 'additional')
                                                        رسوم إضافية
                                                    @elseif($ticket->fee_type === 'military_education')
                                                        مصاريف التربية العسكرية
                                                    @elseif($ticket->fee_type === 'other')
                                                        {{ $ticket->fee_name ?? 'مصاريف أخرى' }}
                                                    @else
                                                        رسوم تسجيل
                                                    @endif
                                                </td>
                                                @endif
                                                @if(in_array('term', $ticketColumns, true))
                                                <td>
                                                    @if($ticket->year)
                                                        <span class="badge bg-label-primary">{{ $ticket->year->year }}</span>
                                                    @endif
                                                    @if($ticket->semester)
                                                        <span class="badge bg-label-info">{{ $ticket->semester->label() }}</span>
                                                    @endif
                                                </td>
                                                @endif
                                                @if(in_array('amount', $ticketColumns, true))
                                                <td class="text-success fw-bold">{{ number_format($ticket->amount, 2) }} ج.م</td>
                                                @endif
                                                @if(in_array('issued_at', $ticketColumns, true))
                                                <td>{{ $ticket->created_at->format('Y-m-d H:i') }}</td>
                                                @endif
                                                <td class="text-center">
                                                    <div class="btn-group">
                                                        @can('fee_issuance.print_ticket')
                                                        <button type="button" wire:click="printTicket('{{ $ticket->ticket_number }}')" class="btn btn-sm btn-icon btn-label-primary" title="طباعة">
                                                            <i class="ti tabler-printer"></i>
                                                        </button>
                                                        @endcan
                                                        @can('fee_issuance.delete_ticket')
                                                        <button type="button" wire:confirm="هل أنت متأكد من حذف هذه الحافظة؟" wire:click="deleteTicket({{ $ticket->id }})" class="btn btn-sm btn-icon btn-label-danger" title="حذف">
                                                            <i class="ti tabler-trash"></i>
                                                        </button>
                                                        @endcan
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        @endif
    </div>

    @script
    <script>
        $wire.on('alert', (data) => {
            const [payload] = data;
            window.toast(payload.type || 'info', payload.message);
        });
    </script>
    @endscript
</div>