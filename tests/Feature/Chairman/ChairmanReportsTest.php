<?php

use App\Enums\Semester;
use App\Livewire\Admin\Chairman\FinanceReport;
use App\Livewire\Admin\Chairman\SemesterStats;
use App\Livewire\Auth\Login;
use App\Models\Grade;
use App\Models\Registration;
use App\Models\RegistrationCourse;
use App\Models\Student;
use App\Models\StudentFeeTicket;
use App\Models\User;
use App\Models\Year;
use App\Services\ChairmanStatsService;
use Database\Seeders\PermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionsSeeder::class);
    $this->world = billingWorld();

    $this->freshman = chairmanStudent($this->world, 'CH0001', 'freshman', 'registered');
    $this->remaining = chairmanStudent($this->world, 'CH0002', 'remaining', 'registered');
    chairmanStudent($this->world, 'CH0003', 'freshman', 'excused');

    chairmanRegistration($this->world, $this->freshman, 'approved', 2);
    chairmanRegistration($this->world, $this->remaining, 'pending', 1);
    chairmanRegistration($this->world, $this->world['student'], 'rejected', 2);

    chairmanTicket($this->freshman, $this->world['year'], 'registration', 2000, 'paid', discount: 500);
    chairmanTicket($this->remaining, $this->world['year'], 'registration', 3000, 'pending');
    chairmanTicket($this->remaining, $this->world['year'], 'additional', 400, 'paid');
    chairmanTicket($this->remaining, $this->world['year'], 'registration', 9999, 'cancelled');

    fundWallet($this->freshman, 750, $this->world['year']);
});

function chairmanStudent(array $world, string $username, ?string $studyStatus, string $status): Student
{
    return Student::create([
        'name' => 'طالب '.$username,
        'certificate_type_id' => $world['student']->certificate_type_id,
        'national_id' => fake()->unique()->numerify('##############'),
        'username' => $username,
        'password' => bcrypt('password'),
        'plain_password' => 'password',
        'department_id' => $world['department']->id,
        'level_id' => $world['level']->id,
        'year_id' => $world['year']->id,
        'semester' => Semester::FIRST->value,
        'study_status' => $studyStatus,
        'status' => $status,
    ]);
}

function chairmanRegistration(array $world, Student $student, string $status, int $coursesCount): Registration
{
    $registration = Registration::create([
        'student_id' => $student->id,
        'year_id' => $world['year']->id,
        'semester' => Semester::FIRST->value,
        'status' => $status,
    ]);

    foreach ($world['courses']->take($coursesCount) as $course) {
        RegistrationCourse::create([
            'registration_id' => $registration->id,
            'course_id' => $course->id,
            'grade_id' => Grade::pendingDefault()->id,
        ]);
    }

    return $registration;
}

function chairmanTicket(Student $student, Year $year, string $feeType, float $gross, string $status, float $discount = 0, ?Carbon $paidAt = null): StudentFeeTicket
{
    return StudentFeeTicket::create([
        'ticket_number' => 'CH'.uniqid().mt_rand(100, 999),
        'student_id' => $student->id,
        'fee_type' => $feeType,
        'fee_id' => 1,
        'fee_name' => 'مصاريف',
        'amount' => $gross - $discount,
        'original_amount' => $gross,
        'discount_amount' => $discount,
        'status' => $status,
        'payment_method' => $status === 'paid' ? 'cash' : null,
        'year_id' => $year->id,
        'semester' => Semester::FIRST->value,
        'specialization_id' => $student->department->specialization_id,
        'level_id' => $student->level_id,
        'paid_at' => $status === 'paid' ? ($paidAt ?? now()) : null,
    ]);
}

function chairmanUser(array $permissions): User
{
    $user = User::factory()->create();
    $user->givePermissionTo($permissions);

    return $user;
}

it('registers the chairman permissions in the user permissions matrix', function () {
    expect(array_keys(config('permissions.chairman_reports.actions')))
        ->toBe(['students_stats', 'registration_stats', 'fees_stats', 'finance_report', 'export']);

    $this->actingAs(User::factory()->create(['is_super_admin' => true]))
        ->get(route('users.create'))
        ->assertSee('إحصائيات أعداد الطلاب')
        ->assertSee('تقرير المتحصلات المالية');
});

it('hides the chairman reports from users without the permissions', function () {
    $user = chairmanUser(['dashboard.view']);

    $this->actingAs($user)->get(route('chairman.semester-stats'))->assertForbidden();
    $this->actingAs($user)->get(route('chairman.finance-report'))->assertForbidden();
    $this->actingAs($user)->get(route('dashboard'))->assertDontSee('إحصائيات الترم');
});

it('shows the chairman menu only for the granted reports', function () {
    $user = chairmanUser(['dashboard.view', 'chairman_reports.finance_report']);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertSee(route('chairman.finance-report'))
        ->assertDontSee(route('chairman.semester-stats'));
});

it('computes the semester matrix per level, specialization and study status', function () {
    $values = app(ChairmanStatsService::class)->semesterMatrix(
        $this->world['year']->id,
        Semester::FIRST,
        ['students_stats', 'registration_stats', 'fees_stats'],
    );

    $levelId = $this->world['level']->id;
    $specializationId = $this->world['specialization']->id;
    $freshman = ChairmanStatsService::cellKey($levelId, $specializationId, 'freshman');
    $remaining = ChairmanStatsService::cellKey($levelId, $specializationId, 'remaining');

    expect($values['total_students'][$freshman])->toEqual(2)
        ->and($values['enrolled_students'][$freshman])->toEqual(1)
        ->and($values['registered_students'][$freshman])->toEqual(1)
        ->and($values['approved_students'][$freshman])->toEqual(1)
        ->and($values['registered_hours'][$freshman])->toEqual(6)
        ->and($values['approved_hours'][$freshman])->toEqual(6)
        ->and($values['registered_students'][$remaining])->toEqual(1)
        ->and($values['approved_students'][$remaining])->toEqual(0)
        ->and($values['pending_students'][$remaining])->toEqual(1)
        ->and($values['registered_hours'][$remaining])->toEqual(3)
        ->and($values['approved_hours'][$remaining])->toEqual(0)
        ->and($values['study_due'][$freshman])->toEqual(2000)
        ->and($values['study_paid'][$freshman])->toEqual(1500)
        ->and($values['study_discount'][$freshman])->toEqual(500)
        ->and($values['study_remaining'][$freshman])->toEqual(0)
        ->and($values['study_due'][$remaining])->toEqual(3000)
        ->and($values['study_remaining'][$remaining])->toEqual(3000)
        ->and($values['other_paid'][$remaining])->toEqual(400)
        ->and($values['wallet_balance'][$freshman])->toEqual(750);
});

it('only shows the stat rows the user is allowed to see', function () {
    $user = chairmanUser(['chairman_reports.students_stats']);

    Livewire::actingAs($user)->test(SemesterStats::class)
        ->assertSee('إجمالي عدد الطلاب')
        ->assertDontSee('الطلاب المسجلين')
        ->assertDontSee('إجمالي المصاريف الدراسية المستحقة')
        ->assertDontSee('تصدير Excel');

    $table = Livewire::actingAs($user)->test(SemesterStats::class)->instance()->table();

    expect(array_keys($table['rows']))->toBe(['total_students', 'enrolled_students'])
        ->and($table['rows']['total_students']['total'])->toEqual(4);
});

it('summarises every level in one column each on the default tab', function () {
    $user = chairmanUser(['chairman_reports.students_stats', 'chairman_reports.registration_stats']);

    $table = Livewire::actingAs($user)->test(SemesterStats::class)->instance()->table();
    $key = 'L'.$this->world['level']->id;

    expect(collect($table['columns'])->pluck('key')->all())->toBe([$key])
        ->and($table['rows']['total_students']['cells'][$key])->toEqual(4)
        ->and($table['rows']['registered_hours']['cells'][$key])->toEqual(9);
});

it('splits a level tab into specialization and study status columns', function () {
    $user = chairmanUser(['chairman_reports.students_stats']);
    $specializationId = $this->world['specialization']->id;

    $screen = Livewire::actingAs($user)->test(SemesterStats::class)
        ->call('selectLevel', (string) $this->world['level']->id)
        ->assertSee('مستجد');

    $cells = $screen->instance()->table()['rows']['total_students']['cells'];

    expect($cells["D{$specializationId}-freshman"])->toEqual(2)
        ->and($cells["D{$specializationId}-remaining"])->toEqual(1)
        ->and($cells["D{$specializationId}-none"])->toEqual(1);

    $collapsed = $screen->set('byStudyStatus', false)->instance()->table();

    expect($collapsed['columns'])->toHaveCount(1)
        ->and($collapsed['rows']['total_students']['cells']["D{$specializationId}"])->toEqual(4);

    $screen->call('selectLevel', '999999')->assertSet('levelTab', SemesterStats::ALL_LEVELS);
});

it('requires the export permission to download the semester stats', function () {
    Livewire::actingAs(chairmanUser(['chairman_reports.fees_stats']))
        ->test(SemesterStats::class)
        ->call('exportCsv')
        ->assertForbidden();

    Livewire::actingAs(chairmanUser(['chairman_reports.fees_stats', 'chairman_reports.export']))
        ->test(SemesterStats::class)
        ->call('exportCsv')
        ->assertFileDownloaded();
});

it('reports paid collections in the date range by fee category', function () {
    chairmanTicket($this->freshman, $this->world['year'], 'military_education', 300, 'paid', paidAt: now()->subYear());

    $report = app(ChairmanStatsService::class)->collectionsReport(now()->startOfMonth(), now());
    $specializationId = $this->world['specialization']->id;
    $levelId = $this->world['level']->id;

    expect($report['categories']['registration']['cells'][$specializationId][$levelId])->toEqual(1500)
        ->and($report['categories']['additional']['total'])->toEqual(400)
        ->and($report['categories']['military_education']['total'])->toEqual(0)
        ->and($report['overall']['total'])->toEqual(1900)
        ->and($report['overall']['count'])->toBe(2)
        ->and($report['methods']['cash']['total'])->toEqual(1900);
});

it('validates the finance report date range', function () {
    Livewire::actingAs(chairmanUser(['chairman_reports.finance_report']))
        ->test(FinanceReport::class)
        ->assertSee('إجمالي المتحصلات')
        ->call('selectCategory', 'additional')
        ->assertSet('category', 'additional')
        ->call('selectCategory', 'unknown')
        ->assertSet('category', 'overall')
        ->set('fromDate', now()->addDay()->toDateString())
        ->assertHasErrors(['fromDate'])
        ->call('setRange', 'today')
        ->assertHasNoErrors()
        ->assertSet('fromDate', now()->toDateString());
});

it('sends chairman-only accounts to their reports after login', function () {
    $user = User::factory()->create(['email' => 'chairman@example.com', 'password' => bcrypt('secret123')]);
    $user->givePermissionTo('chairman_reports.finance_report');

    Livewire::test(Login::class)
        ->set('identifier', 'chairman@example.com')
        ->set('password', 'secret123')
        ->call('login')
        ->assertRedirect(route('chairman.finance-report'));
});
