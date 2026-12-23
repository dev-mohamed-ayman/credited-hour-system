<?php

use App\Enums\Semester;
use App\Enums\SemesterStatus;
use App\Livewire\Admin\YearSettings;
use App\Models\User;
use App\Models\Year;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach (['years.view', 'years.edit'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo(['years.view', 'years.edit']);

    $this->runningYear = Year::create([
        'year' => '2025/2026',
        'first_semester_status' => SemesterStatus::DISABLED,
        'second_semester_status' => SemesterStatus::CLOSED_REGISTRATION,
        'summer_semester_status' => SemesterStatus::DISABLED,
    ]);

    $this->nextYear = Year::create(['year' => '2026/2027']);
});

it('refuses to open a term while another year still has one', function (string $status) {
    Livewire::actingAs($this->admin)
        ->test(YearSettings::class)
        ->call('selectYear', $this->nextYear->id)
        ->call('updateSemester', Semester::FIRST->value, $status)
        ->assertDispatched('toast', fn (string $name, array $params) => $params[0]['type'] === 'error'
            && str_contains($params[0]['message'], 'الترم الثاني في 2025/2026'));

    expect($this->nextYear->fresh()->getCurrentSemester())->toBeNull()
        ->and($this->runningYear->fresh()->getCurrentSemester())->toBe(Semester::SECOND);
})->with([
    'open registration' => SemesterStatus::OPEN_REGISTRATION->value,
    'closed registration' => SemesterStatus::CLOSED_REGISTRATION->value,
]);

it('opens the new year once the old one is disabled', function () {
    Livewire::actingAs($this->admin)
        ->test(YearSettings::class)
        ->call('selectYear', $this->runningYear->id)
        ->call('updateSemester', Semester::SECOND->value, SemesterStatus::DISABLED->value)
        ->call('selectYear', $this->nextYear->id)
        ->call('updateSemester', Semester::FIRST->value, SemesterStatus::OPEN_REGISTRATION->value)
        ->assertNotDispatched('toast');

    expect(Year::current()->is($this->nextYear))->toBeTrue()
        ->and(Year::currentSemester())->toBe(Semester::FIRST)
        ->and($this->runningYear->fresh()->getCurrentSemester())->toBeNull();
});

it('still moves between the terms of the running year', function () {
    Livewire::actingAs($this->admin)
        ->test(YearSettings::class)
        ->call('selectYear', $this->runningYear->id)
        ->call('updateSemester', Semester::SUMMER->value, SemesterStatus::OPEN_REGISTRATION->value);

    $runningYear = $this->runningYear->fresh();

    expect($runningYear->getCurrentSemester())->toBe(Semester::SUMMER)
        ->and($runningYear->second_semester_status)->toBe(SemesterStatus::DISABLED);
});

it('shows the running year and term on the years list', function () {
    $this->actingAs($this->admin)
        ->get(route('years.index'))
        ->assertSuccessful()
        ->assertSeeText('السنة الدراسية الحالية: 2025/2026')
        ->assertSeeText('الترم الشغال: الترم الثاني')
        ->assertSeeText('الحالية');
});

it('warns on the years list when no year is running', function () {
    $this->runningYear->setSemesterStatus(Semester::FIRST, SemesterStatus::DISABLED);

    $this->actingAs($this->admin)
        ->get(route('years.index'))
        ->assertSuccessful()
        ->assertSeeText('لا توجد سنة دراسية مفعّلة حالياً');
});
