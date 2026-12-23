<?php

use App\Models\Department;
use App\Models\Specialization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach (['departments.view', 'departments.create', 'departments.edit'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo(['departments.view', 'departments.create', 'departments.edit']);
    $this->specialization = Specialization::create(['name' => 'علوم حاسب', 'code' => 'CS']);
});

it('no longer has the unused cgpa column on departments', function () {
    expect(Schema::hasColumn('departments', 'cgpa'))->toBeFalse();
});

it('no longer has the unused lecture schedule pivot on departments', function () {
    expect(Schema::hasTable('department_lecture_schedule'))->toBeFalse()
        ->and(Schema::hasTable('lecture_schedule_section'))->toBeFalse();
});

it('creates a department from its name and specialization only', function () {
    $this->actingAs($this->admin)
        ->post(route('departments.store'), ['name' => 'شعبة أ', 'specialization_id' => $this->specialization->id])
        ->assertRedirect(route('departments.index'));

    expect(Department::where('name', 'شعبة أ')->where('specialization_id', $this->specialization->id)->exists())->toBeTrue();
});

it('shows the department forms without a cgpa field', function () {
    $department = Department::create(['name' => 'شعبة أ', 'specialization_id' => $this->specialization->id]);

    $this->actingAs($this->admin)->get(route('departments.create'))->assertSuccessful()->assertDontSee('CGPA');
    $this->actingAs($this->admin)->get(route('departments.edit', $department))->assertSuccessful()->assertDontSee('CGPA');
    $this->actingAs($this->admin)->get(route('departments.index'))->assertSuccessful()->assertDontSee('CGPA');
});
