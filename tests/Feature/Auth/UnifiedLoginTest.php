<?php

use App\Livewire\Admin\Platform\StudentNotifications;
use App\Livewire\Auth\Login;
use App\Models\AcademicAdvisor;
use App\Models\Instructor;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

function staffLogin(string $identifier, string $password): \Livewire\Features\SupportTesting\Testable
{
    return Livewire::test(Login::class)->set('identifier', $identifier)->set('password', $password)->call('login');
}

it('serves the student platform at the site root and the staff portal under /admin', function () {
    expect(route('student.login', absolute: false))->toBe('/login')
        ->and(route('student.dashboard', absolute: false))->toBe('/')
        ->and(route('login', absolute: false))->toBe('/admin/login')
        ->and(route('dashboard', absolute: false))->toBe('/admin');

    $this->get('/login')->assertSuccessful()->assertSee('الكود الجامعي');
    $this->get('/admin/login')->assertSuccessful()->assertSee('البريد الإلكتروني أو اسم المستخدم');
});

it('signs an admin in by email without asking for a role', function () {
    Permission::firstOrCreate(['name' => 'dashboard.view', 'guard_name' => 'web']);
    $admin = User::factory()->create(['email' => 'boss@example.com', 'password' => bcrypt('secret123')]);
    $admin->givePermissionTo('dashboard.view');

    staffLogin('boss@example.com', 'secret123')->assertRedirect(route('dashboard'));

    expect(auth('web')->id())->toBe($admin->id)
        ->and(auth('advisor')->check())->toBeFalse()
        ->and(auth('instructor')->check())->toBeFalse();
});

it('signs an academic advisor in by username on the same page', function () {
    $advisor = AcademicAdvisor::factory()->create(['username' => 'adv.one', 'password' => 'secret123', 'is_active' => true]);

    staffLogin('adv.one', 'secret123')->assertRedirect(route('advisor.dashboard'));

    expect(auth('advisor')->id())->toBe($advisor->id)->and(auth('web')->check())->toBeFalse();
});

it('signs an instructor in by username on the same page', function () {
    $instructor = Instructor::factory()->create(['username' => 'dr.one', 'password' => 'secret123']);

    staffLogin('dr.one', 'secret123')->assertRedirect(route('instructor.home'));

    expect(auth('instructor')->id())->toBe($instructor->id)->and(auth('advisor')->check())->toBeFalse();
});

it('refuses deactivated advisors, wrong passwords and students on the staff page', function () {
    AcademicAdvisor::factory()->create(['username' => 'adv.off', 'password' => 'secret123', 'is_active' => false]);
    Student::factory()->create(['username' => 'CS100200', 'password' => 'secret123']);
    User::factory()->create(['email' => 'boss@example.com', 'password' => bcrypt('secret123')]);

    staffLogin('adv.off', 'secret123')->assertNoRedirect()->assertDispatched('toast');
    staffLogin('CS100200', 'secret123')->assertNoRedirect();
    staffLogin('boss@example.com', 'wrong-password')->assertNoRedirect();

    expect(auth('advisor')->check() || auth('web')->check() || auth('student')->check())->toBeFalse();
});

it('returns an advisor to the advisor page they were sent away from', function () {
    AcademicAdvisor::factory()->create(['username' => 'adv.one', 'password' => 'secret123', 'is_active' => true]);

    $this->get(route('advisor.chat.index'))->assertRedirect(route('login'));

    staffLogin('adv.one', 'secret123')->assertRedirect(route('advisor.chat.index'));
});

it('sends a signed-in advisor or instructor from the staff login page to their own portal', function () {
    $this->actingAs(AcademicAdvisor::factory()->create(['is_active' => true]), 'advisor')
        ->get(route('login'))
        ->assertRedirect(route('advisor.dashboard'));

    auth('advisor')->logout();

    $this->actingAs(Instructor::factory()->create(), 'instructor')
        ->get(route('login'))
        ->assertRedirect(route('instructor.home'));
});

it('keeps old links working', function () {
    $this->get('/student')->assertRedirect('/')->assertStatus(301);
    $this->get('/student/exam-schedule?term=2')->assertRedirect('/exam-schedule?term=2');
    $this->get('/advisor/login')->assertRedirect('/admin/login');
    $this->get('/instructor/login')->assertRedirect('/admin/login');
});

it('sends signed-out staff to the staff login page and students to theirs', function () {
    $this->actingAs(AcademicAdvisor::factory()->create(['is_active' => true]), 'advisor')
        ->post(route('advisor.logout'))
        ->assertRedirect(route('login'));

    $this->actingAs(Student::factory()->create(), 'student')
        ->post(route('student.logout'))
        ->assertRedirect(route('student.login'));
});

it('accepts only student platform pages as notification links', function () {
    expect(StudentNotifications::isStudentPlatformUrl(route('student.exam-schedule')))->toBeTrue()
        ->and(StudentNotifications::isStudentPlatformUrl(url('/')))->toBeTrue()
        ->and(StudentNotifications::isStudentPlatformUrl(route('dashboard')))->toBeFalse()
        ->and(StudentNotifications::isStudentPlatformUrl(route('advisor.dashboard')))->toBeFalse()
        ->and(StudentNotifications::isStudentPlatformUrl('https://example.org/exam-schedule'))->toBeFalse()
        ->and(StudentNotifications::isStudentPlatformUrl(url('/no-such-page')))->toBeFalse();
});
