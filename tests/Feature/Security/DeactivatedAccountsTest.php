<?php

use App\Http\Middleware\EnsureAdvisorAccountIsActive;
use App\Http\Middleware\EnsureInstructorAccountIsActive;
use App\Models\AcademicAdvisor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Mechanisms\PersistentMiddleware\PersistentMiddleware;

uses(RefreshDatabase::class);

it('signs out an academic advisor deactivated mid-session', function () {
    $advisor = AcademicAdvisor::factory()->create(['is_active' => true]);
    $this->actingAs($advisor, 'advisor');

    $this->get(route('advisor.dashboard'))->assertSuccessful();

    $advisor->update(['is_active' => false]);

    $this->get(route('advisor.dashboard'))
        ->assertRedirect(route('advisor.login'))
        ->assertSessionHas('error', 'تم إيقاف حسابك. برجاء التواصل مع إدارة المعهد.');

    expect(auth('advisor')->check())->toBeFalse();
});

it('rejects the actions of a deactivated advisor that are not page visits', function () {
    $advisor = AcademicAdvisor::factory()->create(['is_active' => false]);
    $this->actingAs($advisor, 'advisor');

    $this->postJson(route('advisor.logout'))->assertForbidden();

    expect(auth('advisor')->check())->toBeFalse();
});

it('shows the suspension message on the advisor login page', function () {
    $this->withSession(['error' => 'تم إيقاف حسابك. برجاء التواصل مع إدارة المعهد.'])
        ->get(route('advisor.login'))
        ->assertSee('تم إيقاف حسابك. برجاء التواصل مع إدارة المعهد.');
});

it('also checks the account on every Livewire action, not only on page visits', function () {
    expect(app(PersistentMiddleware::class)->getPersistentMiddleware())
        ->toContain(EnsureAdvisorAccountIsActive::class, EnsureInstructorAccountIsActive::class);
});
