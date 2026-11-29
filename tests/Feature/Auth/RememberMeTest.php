<?php

use App\Livewire\Advisor\Auth\Login as AdvisorLogin;
use App\Livewire\Student\Auth\Login as StudentLogin;
use App\Models\AcademicAdvisor;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('remembers a student who ticks "remember me"', function () {
    $student = Student::factory()->create(['username' => 'CS999001', 'password' => 'Secret@123']);

    Livewire::test(StudentLogin::class)
        ->set('username', 'CS999001')
        ->set('password', 'Secret@123')
        ->set('remember', true)
        ->call('login')
        ->assertRedirect(route('student.dashboard'));

    expect($student->fresh()->remember_token)->not->toBeNull();
});

it('remembers an advisor who ticks "remember me"', function () {
    $advisor = AcademicAdvisor::create(['name' => 'مرشد', 'username' => 'adv.remember', 'password' => 'Secret@123', 'max_students' => 10, 'is_active' => true]);

    Livewire::test(AdvisorLogin::class)
        ->set('username', 'adv.remember')
        ->set('password', 'Secret@123')
        ->set('remember', true)
        ->call('login')
        ->assertRedirect(route('advisor.dashboard'));

    expect($advisor->fresh()->remember_token)->not->toBeNull();
});
