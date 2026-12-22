<?php

namespace App\Livewire\Admin\Finance;

use App\Exceptions\FeePaymentException;
use App\Models\DailyPaymentDateTime;
use App\Models\Setting;
use App\Models\StudentFeeTicket;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class FeePayment extends Component
{
    public $ticketNumber;

    public $tickets = [];

    public $ticket;

    public $selectedTickets = [];

    public $selectAll = true;

    public $ministerialReceiptNumber;

    public $paymentMethod = 'cash'; // 'cash', 'credit', 'both'

    public $visaLastFour;

    /**
     * The part paid in cash when paying by cash and visa together; the rest is the visa part.
     */
    public $cashAmount;

    public $showForm = false;

    public $currentOpenDay;

    public function updatedSelectAll($value)
    {
        if ($value) {
            $this->selectedTickets = collect($this->tickets)
                ->filter(fn ($t) => $t->status !== 'paid')
                ->pluck('id')
                ->toArray();
        } else {
            $this->selectedTickets = [];
        }
    }

    public function updatedSelectedTickets()
    {
        $unpaidTicketIds = collect($this->tickets)
            ->filter(fn ($t) => $t->status !== 'paid')
            ->pluck('id')
            ->toArray();

        $this->selectAll = empty(array_diff($unpaidTicketIds, $this->selectedTickets));
    }

    public function mount()
    {
        $this->generateNextReceiptNumber();
        $this->currentOpenDay = DailyPaymentDateTime::whereNull('end_date')->first();
    }

    public function generateNextReceiptNumber()
    {
        $settings = Setting::first();
        if ($settings) {
            $next = $settings->ministerial_receipt_current + 1;
            if ($next > $settings->ministerial_receipt_end) {
                $this->ministerialReceiptNumber = 'انتهى المدى المحدد';
            } else {
                $this->ministerialReceiptNumber = $next;
            }
        } else {
            $this->ministerialReceiptNumber = 'لم يتم ضبط الإعدادات';
        }
    }

    public function searchTicket()
    {
        $this->validate([
            'ticketNumber' => 'required|string',
        ]);

        // Parse the ticket number input
        $parts = explode(',', $this->ticketNumber);

        if (count($parts) === 1) {
            // Single ticket
            $ticket = StudentFeeTicket::where('ticket_number', $parts[0])
                ->with(['student', 'year'])
                ->first();

            if (! $ticket) {
                $this->dispatch('alert', ['type' => 'error', 'message' => 'لم يتم العثور على حافظة بهذا الرقم']);
                $this->showForm = false;
                $this->tickets = [];

                return;
            }

            $this->tickets = [$ticket];
        } else {
            // Range of tickets: first part is full number, second part is last seconds
            $firstTicketNumber = $parts[0];
            $lastSeconds = str_pad(trim($parts[1]), 2, '0', STR_PAD_LEFT);

            // Extract base ticket number parts
            $basePrefix = substr($firstTicketNumber, 0, 10); // up to and including minutes
            $firstSeconds = substr($firstTicketNumber, 10, 2);
            $studentCode = substr($firstTicketNumber, 12);

            // Find all tickets between first and last seconds
            $foundTickets = [];
            $startSec = (int) $firstSeconds;
            $endSec = (int) $lastSeconds;

            // Determine the range (handle wrap-around if needed)
            $range = [];
            if ($endSec >= $startSec) {
                $range = range($startSec, $endSec);
            } else {
                // Wrap around (though unlikely in our case since tickets are sequential)
                $range = array_merge(range($startSec, 59), range(0, $endSec));
            }

            $ticketNumbers = array_map(fn (int $sec) => $basePrefix.str_pad((string) $sec, 2, '0', STR_PAD_LEFT).$studentCode, $range);
            $ticketsByNumber = StudentFeeTicket::query()
                ->whereIn('ticket_number', $ticketNumbers)
                ->with(['student', 'year'])
                ->get()
                ->keyBy('ticket_number');

            foreach ($ticketNumbers as $ticketNumber) {
                if ($ticketsByNumber->has($ticketNumber)) {
                    $foundTickets[] = $ticketsByNumber->get($ticketNumber);
                }
            }

            if (empty($foundTickets)) {
                $this->dispatch('alert', ['type' => 'error', 'message' => 'لم يتم العثور على حوافظ بهذه الأرقام']);
                $this->showForm = false;
                $this->tickets = [];

                return;
            }

            $this->tickets = $foundTickets;
        }

        // Check if any of the tickets are already paid
        $paidTickets = array_filter($this->tickets, fn ($t) => $t->status === 'paid');
        if (! empty($paidTickets)) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'بعض الحوافظ مدفوعة بالفعل']);
        }

        // Select all unpaid tickets by default
        $this->selectedTickets = collect($this->tickets)
            ->filter(fn ($t) => $t->status !== 'paid')
            ->pluck('id')
            ->toArray();

        $this->ticket = $this->tickets[0] ?? null;
        $this->showForm = true;
    }

    public function confirmPayment()
    {
        abort_unless(auth()->user()->can('finance.edit'), 403);

        $this->currentOpenDay = DailyPaymentDateTime::whereNull('end_date')->first();

        if (! $this->currentOpenDay) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'لا يمكن السداد، لا يوجد يوم مفتوح']);

            return;
        }

        $selectedTicketModels = collect($this->tickets)
            ->filter(fn ($t) => in_array($t->id, $this->selectedTickets) && $t->status !== 'paid')
            ->values();
        $selectedTotal = round((float) $selectedTicketModels->sum('amount'), 2);

        if ($this->selectedTickets !== [] && $selectedTicketModels->isEmpty()) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'تم سداد الحوافظ المحددة بالفعل من مستخدم آخر. ابحث عن الحافظة مرة أخرى.']);

            return;
        }

        $this->validate([
            'paymentMethod' => 'required|in:cash,credit,both',
            'visaLastFour' => $this->paymentMethod !== 'cash' ? 'required|digits:4' : 'nullable',
            'selectedTickets' => 'required|array|min:1',
            'cashAmount' => $this->paymentMethod === 'both'
                ? ['required', 'numeric', 'decimal:0,2', 'gt:0', 'lt:'.$selectedTotal]
                : ['nullable'],
        ], [
            'selectedTickets.min' => 'يجب تحديد حافظة واحدة على الأقل للسداد',
            'visaLastFour.required' => 'آخر 4 أرقام من الفيزا مطلوبة.',
            'visaLastFour.digits' => 'آخر 4 أرقام من الفيزا يجب أن تكون 4 أرقام.',
            'cashAmount.required' => 'اكتب المبلغ المدفوع كاش.',
            'cashAmount.numeric' => 'المبلغ المدفوع كاش يجب أن يكون رقماً.',
            'cashAmount.decimal' => 'المبلغ المدفوع كاش يقبل قرشين على الأكثر بعد العلامة العشرية.',
            'cashAmount.gt' => 'المبلغ المدفوع كاش يجب أن يكون أكبر من صفر، وإلا اختر "فيزا".',
            'cashAmount.lt' => 'المبلغ المدفوع كاش يجب أن يكون أقل من الإجمالي ('.number_format($selectedTotal, 2).' ج.م)، وإلا اختر "كاش".',
        ]);

        try {
            $split = DB::transaction(fn () => $this->payTickets($selectedTicketModels, $selectedTotal));
        } catch (FeePaymentException $exception) {
            $this->dispatch('alert', ['type' => 'error', 'message' => $exception->getMessage()]);

            return;
        }

        $message = 'تم سداد '.$selectedTicketModels->count().' حافظة بنجاح بمبلغ إجمالي: '.number_format($selectedTotal, 2).' ج.م';

        if ($this->paymentMethod === 'both') {
            $message .= ' (كاش: '.number_format(collect($split)->sum('cash'), 2).' — فيزا: '.number_format(collect($split)->sum('credit'), 2).')';
        }

        $this->dispatch('alert', ['type' => 'success', 'message' => $message]);
        $this->reset(['ticketNumber', 'tickets', 'showForm', 'visaLastFour', 'paymentMethod', 'cashAmount', 'selectedTickets', 'selectAll']);
        $this->generateNextReceiptNumber();
    }

    /**
     * Pays the tickets inside the caller's transaction. The settings row is locked so two
     * cashiers never hand out the same ministerial receipt number, and the tickets are
     * locked and re-read so a ticket another cashier just paid is never paid (and
     * deposited into the wallet) twice.
     *
     * @param  Collection<int, StudentFeeTicket>  $shownTickets
     * @return array<int, array{cash: float, credit: float, method: string}>
     *
     * @throws FeePaymentException
     */
    private function payTickets(Collection $shownTickets, float $shownTotal): array
    {
        $settings = Setting::query()->lockForUpdate()->first();

        $locked = StudentFeeTicket::query()
            ->with('student')
            ->whereKey($shownTickets->pluck('id')->all())
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $selectedTicketModels = $shownTickets->map(fn (StudentFeeTicket $ticket) => $locked->get($ticket->id))->filter()->values();

        if ($selectedTicketModels->count() !== $shownTickets->count()
            || $selectedTicketModels->contains(fn (StudentFeeTicket $ticket) => $ticket->status === 'paid')) {
            throw new FeePaymentException('تم سداد بعض هذه الحوافظ أو حذفها من مستخدم آخر الآن. ابحث عن الحافظة مرة أخرى.');
        }

        if (round((float) $selectedTicketModels->sum('amount'), 2) !== $shownTotal) {
            throw new FeePaymentException('تغيرت قيمة الحوافظ منذ عرضها. ابحث عن الحافظة مرة أخرى.');
        }

        $registrationFeesCount = $selectedTicketModels
            ->filter(fn (StudentFeeTicket $ticket) => $ticket->fee_type === 'registration' && (float) $ticket->amount > 0)
            ->count();
        $next = (int) $settings?->ministerial_receipt_current + 1;

        if ($registrationFeesCount > 0 && ($settings === null || $next + $registrationFeesCount - 1 > $settings->ministerial_receipt_end)) {
            throw new FeePaymentException('لا يمكن السداد، لقد وصلت لنهاية مدى الأرقام الوزارية');
        }

        $split = $this->splitPayment($selectedTicketModels, $shownTotal);

        $currentReceiptNumber = $next;

        foreach ($selectedTicketModels as $ticket) {
            ['cash' => $cash, 'credit' => $credit, 'method' => $method] = $split[$ticket->id];

            $updateData = [
                'status' => 'paid',
                'payment_method' => $method,
                'cash_amount' => $cash,
                'credit_amount' => $credit,
                'visa_last_four' => $method === 'cash' ? null : $this->visaLastFour,
                'paid_at' => now(),
            ];

            if ((float) $ticket->amount <= 0) {
                $updateData['notes'] = trim(($ticket->notes ? $ticket->notes.' — ' : '').'سداد بخصم كامل');
            }

            if ($ticket->fee_type === 'registration' && (float) $ticket->amount > 0) {
                $updateData['ministerial_receipt_number'] = $currentReceiptNumber;
                $currentReceiptNumber++;
            }

            $ticket->update($updateData);

            if ((float) $ticket->amount > 0) {
                app(\App\Services\WalletService::class)->deposit(
                    student: $ticket->student,
                    amount: $ticket->amount,
                    yearId: $ticket->year_id,
                    semester: $ticket->semester,
                    reason: 'إيداع مبلغ مالي من سداد حافظة',
                    reference: $ticket,
                    performedBy: auth()->user()
                );
            }
        }

        if ($registrationFeesCount > 0) {
            $settings->update([
                'ministerial_receipt_current' => $currentReceiptNumber - 1,
            ]);
        }

        return $split;
    }

    /**
     * How each ticket is paid. With cash and visa together, the cash covers the tickets in
     * order and the visa covers the rest, so every ticket's two parts add up to its amount.
     *
     * @param  Collection<int, StudentFeeTicket>  $tickets
     * @return array<int, array{cash: float, credit: float, method: string}>
     */
    private function splitPayment(Collection $tickets, float $total): array
    {
        $cashLeftInPiasters = match ($this->paymentMethod) {
            'cash' => (int) round($total * 100),
            'credit' => 0,
            default => (int) round((float) $this->cashAmount * 100),
        };

        $split = [];

        foreach ($tickets as $ticket) {
            $amountInPiasters = max(0, (int) round((float) $ticket->amount * 100));
            $cashInPiasters = min($cashLeftInPiasters, $amountInPiasters);
            $cashLeftInPiasters -= $cashInPiasters;
            $creditInPiasters = $amountInPiasters - $cashInPiasters;

            $split[$ticket->id] = [
                'cash' => $cashInPiasters / 100,
                'credit' => $creditInPiasters / 100,
                'method' => match (true) {
                    $amountInPiasters === 0 => $this->paymentMethod,
                    $creditInPiasters === 0 => 'cash',
                    $cashInPiasters === 0 => 'credit',
                    default => 'both',
                },
            ];
        }

        return $split;
    }

    /**
     * Arabic names for the fields in validation messages.
     *
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'ticketNumber' => 'رقم الحافظة',
            'paymentMethod' => 'نوع السداد',
            'visaLastFour' => 'آخر 4 أرقام من الفيزا',
            'selectedTickets' => 'الحوافظ المحددة',
            'cashAmount' => 'المبلغ المدفوع كاش',
        ];
    }

    public function render()
    {
        return view('livewire.admin.finance.fee-payment')
            ->extends('admin.layouts.app')
            ->section('content');
    }
}
