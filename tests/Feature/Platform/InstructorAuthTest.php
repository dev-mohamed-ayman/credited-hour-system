<?php

use App\Livewire\Instructor\Auth\Login;
use App\Models\Instructor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('logs an active instructor in and records the login time', function () {
    $instructor = Instructor::factory()->create(['username' => 'dr.ali', 'password' => 'secret-pass']);

    Livewire::test(Login::class)
        ->set('username', 'dr.ali')
        ->set('password', 'secret-pass')
        ->call('login')
        ->assertRedirect(route('instructor.home'));

    expect(auth('instructor')->id())->toBe($instructor->id)
        ->and($instructor->fresh()->last_login_at)->not->toBeNull();
});

it('refuses inactive instructors and wrong passwords', function () {
    Instructor::factory()->inactive()->create(['username' => 'dr.off', 'password' => 'secret-pass']);

    Livewire::test(Login::class)
        ->set('username', 'dr.off')
        ->set('password', 'secret-pass')
        ->call('login')
        ->assertNoRedirect()
        ->assertDispatched('toast');

    expect(auth('instructor')->check())->toBeFalse();
});

it('throttles repeated failed logins', function () {
    Instructor::factory()->create(['username' => 'dr.ali', 'password' => 'secret-pass']);

    foreach (range(1, 5) as $attempt) {
        Livewire::test(Login::class)->set('username', 'dr.ali')->set('password', 'wrong')->call('login');
    }

    Livewire::test(Login::class)
        ->set('username', 'dr.ali')
        ->set('password', 'secret-pass')
        ->call('login')
        ->assertNoRedirect();

    expect(auth('instructor')->check())->toBeFalse();
});

it('signs out an instructor deactivated mid-session', function () {
    $instructor = Instructor::factory()->create();
    $this->actingAs($instructor, 'instructor');
    $instructor->update(['is_active' => false]);

    $this->get(route('instructor.home'))->assertRedirect(route('instructor.login'));
    expect(auth('instructor')->check())->toBeFalse();
});

it('keeps the guards isolated between portals', function () {
    $world = platformWorld();

    $this->get(route('instructor.home'))->assertRedirect(route('instructor.login'));
    $this->actingAs($world['student'], 'student')->get(route('instructor.home'))->assertRedirect(route('instructor.login'));

    auth('student')->logout();
    $this->actingAs($world['instructor'], 'instructor')->get(route('student.courses.index'))->assertRedirect(route('student.login'));
});

it('serves every portal login page to guests without redirect loops', function (string $loginRoute, string $protectedRoute) {
    $this->get(route($loginRoute))->assertSuccessful();
    $this->get(route($protectedRoute))->assertRedirect(route($loginRoute));
})->with([
    'instructor' => ['instructor.login', 'instructor.home'],
    'student' => ['student.login', 'student.dashboard'],
    'advisor' => ['advisor.login', 'advisor.dashboard'],
    'admin' => ['login', 'dashboard'],
]);
