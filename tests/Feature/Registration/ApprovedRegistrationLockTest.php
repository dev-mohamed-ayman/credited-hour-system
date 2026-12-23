<?php

use App\Enums\RegistrationStatus;
use App\Enums\Semester;
use App\Livewire\Admin\RegistrationRecord\Index as RegistrationRecordIndex;
use App\Livewire\Admin\RegistrationRecord\Show as RegistrationRecordShow;
use App\Livewire\Student\CourseRegistration\Index as StudentCourseRegistration;
use App\Models\Grade;
use App\Models\Registration;
use App\Models\RegistrationCourse;
use App\Services\CourseRegistrationService;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->world = billingWorld();
    Permission::firstOrCreate(['name' => 'course_registrations.reopen', 'guard_name' => 'web']);
    fundWallet($this->world['student'], 5000, $this->world['year']);
});

function saveAsStudent(array $world, array $courseIds): array
{
    auth('student')->login($world['student']);

    $result = app(CourseRegistrationService::class)->save($world['student'], $world['year'], Semester::FIRST, $courseIds);

    auth('student')->logout();

    return $result;
}

it('lets the student change a registration that is not approved yet', function () {
    $result = saveAsStudent($this->world, [$this->world['courses'][0]->id]);

    expect($result['success'])->toBeTrue()
        ->and(Registration::sole()->status)->toBe(RegistrationStatus::PENDING);
});

it('stops the student from touching an approved registration', function () {
    $registration = chargedRegistration($this->world, 1);

    $result = saveAsStudent($this->world, [$this->world['courses'][1]->id]);

    expect($result['success'])->toBeFalse()
        ->and($result['message'])->toBe(CourseRegistrationService::APPROVED_LOCK_MESSAGE)
        ->and($registration->fresh()->status)->toBe(RegistrationStatus::APPROVED)
        ->and($registration->courses()->count())->toBe(1);
});

it('still lets the advisor and the admin change an approved registration', function () {
    $registration = chargedRegistration($this->world, 1);

    auth('web')->login($this->world['admin']);
    $result = app(CourseRegistrationService::class)->save($this->world['student'], $this->world['year'], Semester::FIRST, [$this->world['courses'][1]->id]);

    expect($result['success'])->toBeTrue()
        ->and($registration->fresh()->status)->toBe(RegistrationStatus::APPROVED)
        ->and($registration->courses()->count())->toBe(2);
});

it('shows the approved registration to the student as locked, without the save button', function () {
    chargedRegistration($this->world, 1);

    Livewire::actingAs($this->world['student'], 'student')
        ->test(StudentCourseRegistration::class)
        ->assertSee('تم قبول التسجيل')
        ->assertSee(CourseRegistrationService::APPROVED_LOCK_MESSAGE)
        ->assertDontSee('حفظ التسجيل')
        ->call('save')
        ->assertDispatched('toast', fn ($name, $params) => ($params[0]['message'] ?? null) === CourseRegistrationService::APPROVED_LOCK_MESSAGE);
});

it('lets only an admin with the permission reopen an approved registration for the student', function () {
    $registration = chargedRegistration($this->world, 1);

    Livewire::actingAs($this->world['admin'])
        ->test(RegistrationRecordShow::class, ['registration' => $registration])
        ->call('reopenRegistration')
        ->assertForbidden();

    $this->world['admin']->givePermissionTo('course_registrations.reopen');

    Livewire::actingAs($this->world['admin'])
        ->test(RegistrationRecordShow::class, ['registration' => $registration])
        ->call('reopenRegistration');

    expect($registration->fresh()->status)->toBe(RegistrationStatus::PENDING)
        ->and($registration->fresh()->charged_amount)->toEqual('800.00')
        ->and(saveAsStudent($this->world, [$this->world['courses'][1]->id])['success'])->toBeTrue()
        ->and($registration->courses()->count())->toBe(2);
});

it('deletes the whole registration and gives back every pound it took, the ministerial fee included', function () {
    $wallet = app(WalletService::class);
    $registration = chargedRegistration($this->world, 2);

    expect($wallet->getBalance($this->world['student']))->toEqual(5000 - (6 * 100 + 500));

    Livewire::actingAs($this->world['admin'])
        ->test(RegistrationRecordShow::class, ['registration' => $registration])
        ->call('deleteCourse', $registration->courses()->first()->id);

    expect($wallet->getBalance($this->world['student']))->toEqual(5000 - (3 * 100 + 500));

    Livewire::actingAs($this->world['admin'])
        ->test(RegistrationRecordShow::class, ['registration' => $registration->fresh()])
        ->call('deleteRegistration')
        ->assertRedirect(route('registration-records.index'));

    expect($wallet->getBalance($this->world['student']))->toEqual(5000.0)
        ->and(Registration::query()->count())->toBe(0)
        ->and(RegistrationCourse::query()->count())->toBe(0);
});

it('deletes the registration from the records list too', function () {
    $registration = chargedRegistration($this->world, 2);

    Livewire::actingAs($this->world['admin'])
        ->test(RegistrationRecordIndex::class)
        ->call('deleteRegistration', $registration->id)
        ->assertDispatched('toast', type: 'success');

    expect(Registration::query()->count())->toBe(0)
        ->and(app(WalletService::class)->getBalance($this->world['student']))->toEqual(5000.0);
});

it('keeps a registration whose results are already recorded', function () {
    $registration = chargedRegistration($this->world, 1);
    $registration->courses()->first()->update(['grade_id' => Grade::query()->where('name', 'F')->value('id')]);

    $result = app(CourseRegistrationService::class)->deleteRegistration($registration->fresh(), $this->world['admin']);

    expect($result['success'])->toBeFalse()
        ->and(Registration::query()->count())->toBe(1);
});

it('shows the student one registration status: accepted or not', function () {
    expect(RegistrationStatus::APPROVED->label())->toBe('تم قبول التسجيل')
        ->and(RegistrationStatus::PENDING->label())->toBe('لم يتم القبول بعد');

    chargedRegistration($this->world, 1);

    $this->actingAs($this->world['student'], 'student')
        ->get(route('student.dashboard'))
        ->assertSee('تم قبول التسجيل')
        ->assertDontSee('الشؤون المالية');
});
