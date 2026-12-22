<?php

use App\Livewire\Admin\Finance\DailyPayments;
use App\Livewire\Admin\Finance\FeePayment;
use App\Models\DailyPaymentDateTime;
use App\Models\Setting;
use App\Models\StudentFeeTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->world = billingWorld();

    foreach (['finance.view', 'finance.edit'] as $permission) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }
    $this->world['admin']->givePermissionTo(['finance.view', 'finance.edit']);

    Setting::query()->firstOrCreate([])->update(['ministerial_receipt_current' => 100, 'ministerial_receipt_end' => 110]);
    DailyPaymentDateTime::create(['date' => now()->toDateString(), 'start_date' => now()]);
});

/**
 * Tickets issued together, numbered so one search finds them all ("first,last seconds").
 *
 * @param  array<int, float>  $amounts
 */
function splitPaymentTickets(array $world, array $amounts): string
{
    foreach (array_values($amounts) as $index => $amount) {
        issueTicket($world['student'], $world['year'], $amount)
            ->update(['ticket_number' => '2612221030'.sprintf('%02d', 10 + $index).'CS250001']);
    }

    return '261222103010CS250001,'.(10 + count($amounts) - 1);
}

function splitPaymentForm(string $search): \Livewire\Features\SupportTesting\Testable
{
    return Livewire::actingAs(test()->world['admin'])->test(FeePayment::class)
        ->set('ticketNumber', $search)
        ->call('searchTicket');
}

it('records the cash part and works out the visa part of a mixed payment', function () {
    $search = splitPaymentTickets($this->world, [10000]);

    splitPaymentForm($search)
        ->set('paymentMethod', 'both')
        ->set('visaLastFour', '1234')
        ->set('cashAmount', 2000)
        ->call('confirmPayment')
        ->assertHasNoErrors();

    $ticket = StudentFeeTicket::sole();

    expect($ticket->status)->toBe('paid')
        ->and($ticket->payment_method)->toBe('both')
        ->and((float) $ticket->cash_amount)->toBe(2000.0)
        ->and((float) $ticket->credit_amount)->toBe(8000.0)
        ->and($ticket->visa_last_four)->toBe('1234');
});

it('spreads a mixed payment over several tickets, cash first', function () {
    $search = splitPaymentTickets($this->world, [3000, 5000, 2000]);

    splitPaymentForm($search)
        ->set('paymentMethod', 'both')
        ->set('visaLastFour', '1234')
        ->set('cashAmount', 4500.5)
        ->call('confirmPayment')
        ->assertHasNoErrors();

    $tickets = StudentFeeTicket::query()->orderBy('ticket_number')->get();

    expect($tickets->map(fn ($t) => [(float) $t->cash_amount, (float) $t->credit_amount, $t->payment_method])->all())->toBe([
        [3000.0, 0.0, 'cash'],
        [1500.5, 3499.5, 'both'],
        [0.0, 2000.0, 'credit'],
    ])
        ->and($tickets[0]->visa_last_four)->toBeNull()
        ->and($tickets->sum(fn ($t) => $t->cashPortion()))->toBe(4500.5)
        ->and($tickets->sum(fn ($t) => $t->creditPortion()))->toBe(5499.5);
});

it('rejects a cash part that is not between zero and the total', function (mixed $cash, string $rule) {
    $search = splitPaymentTickets($this->world, [10000]);

    splitPaymentForm($search)
        ->set('paymentMethod', 'both')
        ->set('visaLastFour', '1234')
        ->set('cashAmount', $cash)
        ->call('confirmPayment')
        ->assertHasErrors(['cashAmount' => $rule]);

    expect(StudentFeeTicket::sole()->status)->toBe('pending');
})->with([
    'missing' => ['', 'required'],
    'zero' => [0, 'gt'],
    'the whole amount' => [10000, 'lt'],
    'more than the total' => [12000, 'lt'],
    'not a number' => ['abc', 'numeric'],
    'three decimals' => [100.555, 'decimal'],
]);

it('records cash only and visa only payments in full', function (string $method, float $cash, float $credit) {
    $search = splitPaymentTickets($this->world, [10000]);

    splitPaymentForm($search)
        ->set('paymentMethod', $method)
        ->set('visaLastFour', $method === 'cash' ? null : '1234')
        ->call('confirmPayment')
        ->assertHasNoErrors();

    $ticket = StudentFeeTicket::sole();

    expect((float) $ticket->cash_amount)->toBe($cash)
        ->and((float) $ticket->credit_amount)->toBe($credit)
        ->and($ticket->payment_method)->toBe($method);
})->with([
    'cash' => ['cash', 10000.0, 0.0],
    'visa' => ['credit', 0.0, 10000.0],
]);

it('shows the actual cash and visa totals of the day', function () {
    $search = splitPaymentTickets($this->world, [10000]);

    splitPaymentForm($search)
        ->set('paymentMethod', 'both')
        ->set('visaLastFour', '1234')
        ->set('cashAmount', 2000)
        ->call('confirmPayment');

    Livewire::actingAs($this->world['admin'])->test(DailyPayments::class)
        ->assertSee('المحصّل كاش فعلياً')
        ->assertSee('2,000.00')
        ->assertSee('8,000.00');
});

it('counts earlier mixed payments without a recorded split as visa', function () {
    $ticket = issueTicket($this->world['student'], $this->world['year'], 1000, 'paid');
    $ticket->update(['payment_method' => 'both']);

    expect($ticket->cashPortion())->toBe(0.0)->and($ticket->creditPortion())->toBe(1000.0);

    $ticket->update(['payment_method' => 'cash']);

    expect($ticket->cashPortion())->toBe(1000.0)->and($ticket->creditPortion())->toBe(0.0);
});
