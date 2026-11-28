<?php

use App\Enums\RegistrationStatus;
use App\Enums\Semester;
use App\Enums\Student\StudentStatus;
use App\Enums\Student\WithdrawalRefundStatus;
use App\Exceptions\StudentWithdrawalException;
use App\Livewire\Admin\StudentWithdrawal\Index;
use App\Models\Registration;
use App\Models\RegistrationCourse;
use App\Models\StudentActivity;
use App\Models\StudentWithdrawal;
use App\Models\User;
use App\Services\StudentWithdrawalService;
use App\Services\WalletService;
use Database\Seeders\PermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionsSeeder::class);
    $this->world = billingWorld();
    $this->student = $this->world['student'];
    $this->admin = $this->world['admin'];
    $this->admin->givePermissionTo(['student_withdrawals.view', 'student_withdrawals.create', 'student_withdrawals.confirm_refund']);
    $this->service = app(StudentWithdrawalService::class);
});

it('withdraws a registered student, unwinds the current term and keeps the money owed pending', function () {
    $this->student->update(['status' => StudentStatus::REGISTERED]);
    fundWallet($this->student, 2000, $this->world['year']);
    $registration = chargedRegistration($this->world);
    $ticket = issueTicket($this->student, $this->world['year'], 300);

    $pastRegistration = Registration::create([
        'student_id' => $this->student->id,
        'year_id' => $this->world['year']->id,
        'semester' => Semester::SECOND,
        'status' => RegistrationStatus::APPROVED,
    ]);

    expect(app(WalletService::class)->getBalance($this->student))->toBe(900.0)
        ->and($this->service->preview($this->student))->toMatchArray([
            'registrations' => 1, 'courses' => 2, 'registration_refund' => 1100.0, 'expected_refund' => 2000.0, 'cancelled_tickets' => 1,
        ]);

    $this->actingAs($this->admin);
    $withdrawal = $this->service->withdraw($this->student, 'ظروف خاصة', $this->admin);

    expect($withdrawal->refund_status)->toBe(WithdrawalRefundStatus::PENDING)
        ->and((float) $withdrawal->refund_amount)->toBe(2000.0)
        ->and($withdrawal->previous_status)->toBe(StudentStatus::REGISTERED)
        ->and($withdrawal->created_by_user_id)->toBe($this->admin->id)
        ->and($withdrawal->reversal_snapshot['registrations'][0]['courses'])->toHaveCount(2)
        ->and($this->student->fresh()->status)->toBe(StudentStatus::WITHDRAWN)
        ->and(Registration::find($registration->id))->toBeNull()
        ->and(RegistrationCourse::where('registration_id', $registration->id)->exists())->toBeFalse()
        ->and(Registration::find($pastRegistration->id))->not->toBeNull()
        ->and($ticket->fresh()->status)->toBe('cancelled')
        ->and(app(WalletService::class)->getBalance($this->student))->toBe(2000.0)
        ->and(StudentActivity::where('subject_type', StudentWithdrawal::class)->where('causer_id', $this->admin->id)->exists())->toBeTrue();
});

it('closes the withdrawal immediately when the student is owed nothing', function () {
    $withdrawal = $this->service->withdraw($this->student, null, $this->admin);

    expect($withdrawal->refund_status)->toBe(WithdrawalRefundStatus::NONE)
        ->and((float) $withdrawal->refund_amount)->toBe(0.0)
        ->and($this->student->fresh()->status)->toBe(StudentStatus::WITHDRAWN);

    expect(fn () => $this->service->confirmRefund($withdrawal, $this->admin))
        ->toThrow(StudentWithdrawalException::class);
});

it('confirms the refund once, empties the wallet and records who confirmed', function () {
    fundWallet($this->student, 750, $this->world['year']);
    $withdrawal = $this->service->withdraw($this->student, null, $this->admin);
    $confirmer = User::factory()->create();

    $this->service->confirmRefund($withdrawal, $confirmer, 'إيصال 55');

    expect($withdrawal->fresh())
        ->refund_status->toBe(WithdrawalRefundStatus::REFUNDED)
        ->confirmed_by_user_id->toBe($confirmer->id)
        ->confirmation_notes->toBe('إيصال 55')
        ->and((float) $withdrawal->fresh()->refunded_amount)->toBe(750.0)
        ->and(app(WalletService::class)->getBalance($this->student))->toBe(0.0)
        ->and($this->student->walletTransactions()->latest('id')->first()->reason)->toBe('صرف مستحقات الطالب بعد سحب الملف');

    expect(fn () => $this->service->confirmRefund($withdrawal, $confirmer))
        ->toThrow(StudentWithdrawalException::class);
});

it('refuses to withdraw a student twice or a graduate', function (StudentStatus $status) {
    $this->student->update(['status' => $status]);

    expect(fn () => $this->service->withdraw($this->student, null, $this->admin))
        ->toThrow(StudentWithdrawalException::class);
})->with([StudentStatus::WITHDRAWN, StudentStatus::GRADUATED]);

it('makes the portal read-only for a withdrawn student', function () {
    $this->service->withdraw($this->student, null, $this->admin);

    expect($this->student->fresh()->isPortalReadOnly())->toBeTrue();
});

it('withdraws a student and confirms the refund from the page', function () {
    fundWallet($this->student, 200, $this->world['year']);
    $this->actingAs($this->admin);

    $this->get(route('student-withdrawals.index'))->assertSuccessful();

    $component = Livewire::test(Index::class)
        ->set('studentCode', $this->student->username)
        ->call('searchStudent')
        ->assertSet('preview.expected_refund', 200.0)
        ->set('reason', 'رغبة الطالب')
        ->call('withdraw')
        ->assertHasNoErrors()
        ->assertSee('في انتظار صرف المستحقات');

    $withdrawal = StudentWithdrawal::sole();

    $component->call('startConfirm', $withdrawal->id)
        ->set('confirmationNotes', 'تم الاستلام')
        ->call('confirmRefund')
        ->assertSee('تم صرف المستحقات');

    expect($withdrawal->fresh()->refund_status)->toBe(WithdrawalRefundStatus::REFUNDED);
});

it('guards the page and the refund confirmation by permission', function () {
    $viewer = User::factory()->create();

    $this->actingAs($viewer)->get(route('student-withdrawals.index'))->assertForbidden();

    $viewer->givePermissionTo('student_withdrawals.view');
    fundWallet($this->student, 100, $this->world['year']);
    $withdrawal = $this->service->withdraw($this->student, null, $this->admin);

    Livewire::actingAs($viewer)->test(Index::class)
        ->call('startConfirm', $withdrawal->id)
        ->assertForbidden();

    Livewire::actingAs($viewer)->test(Index::class)
        ->set('studentCode', 'X')
        ->call('withdraw')
        ->assertForbidden();
});
