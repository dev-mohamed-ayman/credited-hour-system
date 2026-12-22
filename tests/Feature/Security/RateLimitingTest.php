<?php

use App\Livewire\Advisor\Auth\Login as AdvisorLogin;
use App\Livewire\Auth\Login as AdminLogin;
use App\Livewire\Instructor\Auth\Login as InstructorLogin;
use App\Livewire\Student\Auth\Login as StudentLogin;
use App\Livewire\Student\ChangePassword;
use App\Models\Instructor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->world = billingWorld();
    $this->world['advisor']->update(['is_active' => true]);
});

/**
 * Each portal's login screen, the field it signs in with, a valid identifier and its guard.
 *
 * @return array<string, Closure(): array{0: class-string, 1: string, 2: string, 3: string}>
 */
dataset('portals', [
    'admin' => fn () => [AdminLogin::class, 'email', User::factory()->create(['password' => bcrypt('password')])->email, 'web'],
    'student' => fn () => [StudentLogin::class, 'username', test()->world['student']->username, 'student'],
    'advisor' => fn () => [AdvisorLogin::class, 'username', test()->world['advisor']->username, 'advisor'],
    'instructor' => fn () => [InstructorLogin::class, 'username', Instructor::factory()->create(['password' => bcrypt('password'), 'is_active' => true])->username, 'instructor'],
]);

function attemptLogin(string $component, string $field, string $identifier, string $password): \Livewire\Features\SupportTesting\Testable
{
    return Livewire::test($component)->set($field, $identifier)->set('password', $password)->call('login');
}

it('locks an account after five wrong passwords, even for the right one', function (string $component, string $field, string $identifier, string $guard) {
    foreach (range(1, StudentLogin::MAX_ATTEMPTS_PER_ACCOUNT) as $attempt) {
        attemptLogin($component, $field, $identifier, 'wrong-password')->assertHasNoErrors($field);
    }

    attemptLogin($component, $field, $identifier, 'password')
        ->assertHasErrors($field)
        ->assertSee('محاولات دخول خاطئة كثيرة');

    expect(Auth::guard($guard)->check())->toBeFalse();

    $this->travel(StudentLogin::LOCKOUT_SECONDS + 1)->seconds();

    attemptLogin($component, $field, $identifier, 'password')->assertHasNoErrors($field);
    expect(Auth::guard($guard)->check())->toBeTrue();
})->with('portals');

it('forgets earlier mistakes after a successful login', function (string $component, string $field, string $identifier, string $guard) {
    foreach (range(1, StudentLogin::MAX_ATTEMPTS_PER_ACCOUNT - 1) as $attempt) {
        attemptLogin($component, $field, $identifier, 'wrong-password');
    }

    attemptLogin($component, $field, $identifier, 'password');
    Auth::guard($guard)->logout();

    foreach (range(1, StudentLogin::MAX_ATTEMPTS_PER_ACCOUNT - 1) as $attempt) {
        attemptLogin($component, $field, $identifier, 'wrong-password');
    }

    attemptLogin($component, $field, $identifier, 'password')->assertHasNoErrors($field);
})->with('portals');

it('locks an address that guesses across many accounts', function () {
    foreach (range(1, StudentLogin::MAX_ATTEMPTS_PER_ADDRESS) as $attempt) {
        attemptLogin(StudentLogin::class, 'username', "guess-{$attempt}", 'wrong-password');
    }

    attemptLogin(StudentLogin::class, 'username', $this->world['student']->username, 'password')
        ->assertHasErrors('username');

    expect(Auth::guard('student')->check())->toBeFalse();
});

it('limits wrong current passwords when changing the password', function () {
    $component = Livewire::actingAs($this->world['student'], 'student')->test(ChangePassword::class);

    foreach (range(1, ChangePassword::MAX_WRONG_CURRENT_PASSWORDS) as $attempt) {
        $component->set('current_password', 'wrong-password')
            ->set('password', 'NewPass#2026')
            ->set('password_confirmation', 'NewPass#2026')
            ->call('updatePassword')
            ->assertSee('كلمة المرور الحالية غير صحيحة');
    }

    $component->set('current_password', 'password')->call('updatePassword')->assertSee('محاولات خاطئة كثيرة');

    expect(Hash::check('password', $this->world['student']->fresh()->password))->toBeTrue();
});

it('limits bulk prints per user', function () {
    Permission::firstOrCreate(['name' => 'student_cards_print.view', 'guard_name' => 'web']);
    $this->world['admin']->givePermissionTo('student_cards_print.view');

    foreach (range(1, 15) as $request) {
        $this->actingAs($this->world['admin'])->post(route('print.student.cards.print'))->assertSuccessful();
    }

    $this->actingAs($this->world['admin'])->post(route('print.student.cards.print'))->assertTooManyRequests();
});

it('limits every request, Livewire actions included, per signed-in account', function () {
    expect(app('router')->getMiddlewareGroups()['web'])->toContain('throttle:web');

    $this->actingAs($this->world['student'], 'student');
    expect(\App\Providers\AppServiceProvider::requester(request()))->toBe('student:'.$this->world['student']->id);
});
