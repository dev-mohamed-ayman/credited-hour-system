<?php

use App\Enums\Semester;
use App\Exceptions\InsufficientWalletBalanceException;
use App\Livewire\Admin\Finance\FeeIssuance;
use App\Livewire\Admin\Finance\FeePayment;
use App\Livewire\Admin\Student\Create;
use App\Models\AcademicAdvisorAssignment;
use App\Models\CertificateType;
use App\Models\DailyPaymentDateTime;
use App\Models\Registration;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentFeeTicket;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\RegistrationBillingService;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

/*
 * Two staff members acting on the same record at the same moment. Each test opens the
 * screen twice (both see the same state), lets the first one finish, then submits the
 * second one with its now out-of-date view, as happens when two requests overlap.
 */

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->world = billingWorld();

    foreach (['students.create', 'finance.view', 'finance.create', 'finance.edit'] as $permission) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }
    grantWithDerivedPermissions($this->world['admin'], ['students.create', 'finance.view', 'finance.create', 'finance.edit']);

    AcademicAdvisorAssignment::create(['academic_advisor_id' => $this->world['advisor']->id, 'specialization_id' => $this->world['specialization']->id]);
    $this->world['advisor']->update(['is_active' => true]);

    Setting::query()->firstOrCreate([])->update(['ministerial_receipt_current' => 100, 'ministerial_receipt_end' => 110]);
    DailyPaymentDateTime::create(['date' => now()->toDateString(), 'start_date' => now()]);
});

function openStudentForm(User $admin, array $world, string $name, string $nationalId): \Livewire\Features\SupportTesting\Testable
{
    return Livewire::actingAs($admin)->test(Create::class)
        ->set('name', $name)
        ->set('national_id', $nationalId)
        ->set('specialization_id', $world['specialization']->id)
        ->set('department_id', $world['department']->id)
        ->set('level_id', $world['level']->id)
        ->set('certificate_type_id', CertificateType::query()->value('id'))
        ->set('score', 300);
}

it('gives two students added at the same moment different codes', function () {
    $first = openStudentForm($this->world['admin'], $this->world, 'أحمد محمد علي', '30501011234577');
    $second = openStudentForm($this->world['admin'], $this->world, 'محمود سعيد حسن', '30502021234597');

    expect($first->get('username'))->toBe($second->get('username'));

    $first->call('save')->assertHasNoErrors()->assertRedirect();
    $second->call('save')->assertHasNoErrors()->assertRedirect();

    $codes = Student::query()->whereIn('national_id', ['30501011234577', '30502021234597'])->pluck('username');

    expect($codes)->toHaveCount(2)
        ->and($codes->unique())->toHaveCount(2)
        ->and((int) $this->world['advisor']->fresh()->current_students)->toBe(2);
});

it('never reuses the code of a deleted student', function () {
    $code = Student::generateStudentCode('CS');
    seatCardStudent($this->world, 'طالب محذوف', $code)->delete();

    expect(Student::generateStudentCode('CS'))->not->toBe($code)
        ->and(Student::generateStudentCode('CS'))->toBe(substr($code, 0, -4).str_pad((string) ((int) substr($code, -4) + 1), 4, '0', STR_PAD_LEFT));
});

it('pays a ticket once when two cashiers confirm it at the same moment', function () {
    $ticket = issueTicket($this->world['student'], $this->world['year'], 2000);

    $open = fn () => Livewire::actingAs($this->world['admin'])->test(FeePayment::class)
        ->set('ticketNumber', $ticket->ticket_number)
        ->call('searchTicket')
        ->set('paymentMethod', 'cash');

    $firstCashier = $open();
    $secondCashier = $open();

    $firstCashier->call('confirmPayment');
    $secondCashier->call('confirmPayment')->assertDispatched('alert', fn ($name, $params) => str_contains($params[0]['message'] ?? '', 'مستخدم آخر'));

    expect($ticket->fresh()->ministerial_receipt_number)->toBe('101')
        ->and(WalletTransaction::where('reference_id', $ticket->id)->count())->toBe(1)
        ->and((int) Setting::first()->ministerial_receipt_current)->toBe(101);
});

it('gives two cashiers paying different tickets different ministerial receipts', function () {
    $tickets = collect([2000, 3000])->map(fn ($amount) => issueTicket($this->world['student'], $this->world['year'], $amount));

    $cashiers = $tickets->map(fn (StudentFeeTicket $ticket) => Livewire::actingAs($this->world['admin'])->test(FeePayment::class)
        ->set('ticketNumber', $ticket->ticket_number)
        ->call('searchTicket')
        ->set('paymentMethod', 'cash'));

    expect($cashiers[0]->get('ministerialReceiptNumber'))->toBe($cashiers[1]->get('ministerialReceiptNumber'));

    $cashiers->each->call('confirmPayment');

    expect($tickets->map(fn ($ticket) => $ticket->fresh()->ministerial_receipt_number)->sort()->values()->all())->toBe(['101', '102']);
});

it('issues a fee once when two employees issue it at the same moment', function () {
    $open = fn () => Livewire::actingAs($this->world['admin'])->test(FeeIssuance::class)
        ->set('studentCode', $this->world['student']->username)
        ->call('searchStudent');

    $firstEmployee = $open();
    $secondEmployee = $open();
    $feeKey = 'registration-'.$firstEmployee->get('registrationFees')->first()->id;

    $firstEmployee->set('selectedFees', [$feeKey])->call('generateTickets')->assertRedirect();
    $secondEmployee->set('selectedFees', [$feeKey])->call('generateTickets')->assertNoRedirect();

    expect(StudentFeeTicket::where('fee_type', 'registration')->count())->toBe(1);
});

it('never takes a wallet below zero', function () {
    $wallet = app(WalletService::class);
    $wallet->deposit($this->world['student'], 500, $this->world['year']->id, Semester::FIRST->value, 'إيداع');

    $wallet->withdraw($this->world['student'], 400, $this->world['year']->id, Semester::FIRST->value, 'خصم');

    expect(fn () => $wallet->withdraw($this->world['student'], 400, $this->world['year']->id, Semester::FIRST->value, 'خصم'))
        ->toThrow(InsufficientWalletBalanceException::class)
        ->and($wallet->getBalance($this->world['student']))->toBe(100.0);
});

it('refunds a registration once when two people reject it at the same moment', function () {
    $wallet = app(WalletService::class);
    $wallet->deposit($this->world['student'], 1000, $this->world['year']->id, Semester::FIRST->value, 'إيداع');

    $registration = Registration::create([
        'student_id' => $this->world['student']->id, 'year_id' => $this->world['year']->id,
        'semester' => Semester::FIRST->value, 'status' => 'approved', 'charged_amount' => 600,
    ]);
    $staleCopy = Registration::find($registration->id);

    app(RegistrationBillingService::class)->refundAll($registration);
    app(RegistrationBillingService::class)->refundAll($staleCopy);

    expect($wallet->getBalance($this->world['student']))->toBe(1600.0)
        ->and((float) $registration->fresh()->charged_amount)->toBe(0.0);
});
