<?php

use App\Livewire\Admin\Finance\FeeIssuance;
use App\Livewire\Admin\Student\Index as StudentIndex;
use App\Livewire\Admin\Student\Show as StudentShow;
use App\Livewire\Admin\StudentAffairs\SeatNumbers;
use App\Livewire\Admin\StudentWithdrawal\Index as WithdrawalIndex;
use App\Models\RegistrationFee;
use App\Models\StudentFeeTicket;
use App\Models\User;
use App\Services\PermissionSyncService;
use App\Support\PermissionCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->world = billingWorld();
    $this->student = $this->world['student'];
    app(PermissionSyncService::class)->sync();
});

/**
 * A user holding exactly the given permissions, nothing derived.
 *
 * @param  array<int, string>  $permissions
 */
function staffWith(array $permissions): User
{
    return User::factory()->create()->givePermissionTo($permissions);
}

// ---------------------------------------------------------------- the catalog

test('every student affairs page has its own permissions grouped under the sidebar menu', function () {
    $pages = array_keys(PermissionCatalog::byMenu()['شئون الطلبه']);

    expect($pages)->toContain(
        'students', 'student_profile', 'student_search', 'student_status', 'seat_numbers',
        'student_excuses', 'student_withdrawals', 'student_activities', 'fee_issuance',
        'student_financial_status', 'student_cards_print', 'seat_numbers_print',
        'certificates_print', 'student_warnings', 'student_transfers',
    );
});

test('upgrading keeps what existing staff could do', function () {
    Permission::query()->where('name', 'like', 'student_profile.%')->delete();
    Permission::query()->where('name', 'like', 'fee_issuance.%')->delete();
    Permission::query()->where('name', 'like', 'students.column.%')->delete();

    $clerk = staffWith(['students.view', 'finance.view', 'finance.create']);

    app(PermissionSyncService::class)->sync();
    $clerk = $clerk->fresh();

    expect($clerk->can('student_profile.view'))->toBeTrue()
        ->and($clerk->can('student_profile.section.personal'))->toBeTrue()
        ->and($clerk->can('students.column.plain_password'))->toBeTrue()
        ->and($clerk->can('fee_issuance.view'))->toBeTrue()
        ->and($clerk->can('fee_issuance.issue'))->toBeTrue()
        ->and($clerk->can('fee_issuance.delete_ticket'))->toBeFalse();
});

// ---------------------------------------------------------------- students list

test('a hidden column never renders, even when it was picked before', function () {
    $this->student->update(['plain_password' => 'Secret-Pass-77']);
    $viewer = staffWith(['students.view', 'students.choose_columns', 'students.column.name', 'students.column.username']);

    Livewire::actingAs($viewer)
        ->test(StudentIndex::class)
        ->set('selectedColumns', ['name', 'username', 'plain_password', 'email'])
        ->assertSee($this->student->name)
        ->assertDontSee('Secret-Pass-77')
        ->assertDontSee('كلمة السر')
        ->assertDontSee($this->student->email);
});

test('buttons on the students list follow their own permissions', function () {
    $viewer = staffWith(['students.view', 'students.column.name']);

    Livewire::actingAs($viewer)
        ->test(StudentIndex::class)
        ->assertDontSee('إضافة طالب')
        ->assertDontSee('تعديل بشيت Excel')
        ->assertDontSee('تصفية')
        ->assertDontSee('الإجراءات');
});

test('the advanced filter is ignored without its permission', function () {
    $viewer = staffWith(['students.view', 'students.column.name']);

    Livewire::actingAs($viewer)
        ->test(StudentIndex::class)
        ->set('level_id', 999999)
        ->assertSee($this->student->name)
        ->call('toggleFilters')
        ->assertForbidden();
});

test('table switches need their own permission', function () {
    $editor = staffWith(['students.view', 'students.edit']);

    Livewire::actingAs($editor)
        ->test(StudentIndex::class)
        ->call('toggleBoolean', $this->student->id, 'is_foreign')
        ->assertForbidden();

    $editor->givePermissionTo('students.toggle_is_foreign');

    Livewire::actingAs($editor->fresh())
        ->test(StudentIndex::class)
        ->call('toggleBoolean', $this->student->id, 'is_foreign');

    expect($this->student->fresh()->is_foreign)->toBeTrue();
});

// ---------------------------------------------------------------- student profile

test('the profile needs its own permission', function () {
    Livewire::actingAs(staffWith(['students.view']))
        ->test(StudentShow::class, ['student' => $this->student])
        ->assertForbidden();
});

test('only allowed profile tabs render and the first one opens', function () {
    $this->student->update(['guardian_job' => 'مهندس-استشاري']);
    $viewer = staffWith(['student_profile.view', 'student_profile.section.scores']);

    Livewire::actingAs($viewer)
        ->test(StudentShow::class, ['student' => $this->student])
        ->assertSee('سجل الدرجات')
        ->assertDontSee('البيانات الشخصية')
        ->assertDontSee('مهندس-استشاري')
        ->assertDontSee('تعديل البيانات')
        ->assertViewHas('activeTab', 'scores');
});

// ---------------------------------------------------------------- other pages

test('generating seat numbers needs its own permission', function () {
    Livewire::actingAs(staffWith(['seat_numbers.view']))
        ->test(SeatNumbers::class)
        ->call('generate')
        ->assertForbidden();
});

test('withdrawals list hides columns the viewer may not see', function () {
    Livewire::actingAs(staffWith(['student_withdrawals.view', 'student_withdrawals.column.student']))
        ->test(WithdrawalIndex::class)
        ->assertSeeHtml('<th>الطالب</th>')
        ->assertDontSeeHtml('<th class="text-center">المستحقات</th>')
        ->assertDontSeeHtml('<th>تأكيد الصرف</th>');
});

test('fee issuance actions follow their own permissions', function () {
    Livewire::actingAs(staffWith(['fee_issuance.view']))
        ->test(FeeIssuance::class)
        ->call('generateTickets')
        ->assertForbidden();
});

test('fees from a hidden section are never issued', function () {
    $fee = RegistrationFee::firstOrFail();
    $clerk = staffWith(['fee_issuance.view', 'fee_issuance.issue', 'fee_issuance.section.administrative_fees']);

    Livewire::actingAs($clerk)
        ->test(FeeIssuance::class)
        ->set('studentCode', $this->student->username)
        ->call('searchStudent')
        ->set('selectedFees', ['registration-'.$fee->id])
        ->call('generateTickets');

    expect(StudentFeeTicket::query()->where('fee_type', 'registration')->exists())->toBeFalse();
});

test('the sidebar only lists the student affairs pages the user may open', function () {
    $this->actingAs(grantWithDerivedPermissions(User::factory()->create(), []))
        ->get(route('student-activities.index'))
        ->assertForbidden();

    $viewer = staffWith(['student_activities.view', 'student_warnings.view']);

    $this->actingAs($viewer)
        ->get(route('student-activities.index'))
        ->assertOk()
        ->assertSee('تنبيه الطلاب')
        ->assertDontSee('قائمة الطلاب')
        ->assertDontSee('إصدار حافظة مصاريف');
});

test('print pages use their own permissions', function () {
    $this->actingAs(staffWith(['students.view']))
        ->get(route('print.student.cards.index'))
        ->assertForbidden();

    $this->actingAs(staffWith(['student_cards_print.view']))
        ->get(route('print.student.cards.index'))
        ->assertOk();
});
