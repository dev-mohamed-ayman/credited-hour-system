<?php

use App\Enums\Semester;
use App\Livewire\Admin\Instructor\CourseAssignments;
use App\Livewire\Admin\Instructor\Form;
use App\Livewire\Admin\Platform\Materials as AdminMaterials;
use App\Models\CourseInstructor;
use App\Models\Instructor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->world = platformWorld();
    $this->admin = grantWithDerivedPermissions(User::factory()->create(), ['instructors.view', 'instructors.create', 'instructors.edit', 'instructors.delete', 'learning_platform.view', 'learning_platform.manage_downloads']);
});

it('forbids admins without the permission', function () {
    $this->actingAs(User::factory()->create())->get(route('instructors.index'))->assertForbidden();
    $this->actingAs($this->admin)->get(route('instructors.index'))->assertSuccessful()->assertSee('أعضاء هيئة التدريس');
});

it('creates an instructor with courses for the selected term', function () {
    $course = $this->world['courses']->last();

    Livewire::actingAs($this->admin)
        ->test(Form::class)
        ->set('name', 'أحمد علي')
        ->set('username', 'dr.ahmed')
        ->set('title', 'lecturer')
        ->set('password', 'password123')
        ->set('courseIds', [(string) $course->id])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('instructors.index'));

    $instructor = Instructor::where('username', 'dr.ahmed')->firstOrFail();

    expect($instructor->displayName())->toBe('د. أحمد علي')
        ->and(CourseInstructor::where('instructor_id', $instructor->id)->where('course_id', $course->id)->where('semester', Semester::FIRST->value)->exists())->toBeTrue();
});

it('validates a unique username', function () {
    Instructor::factory()->create(['username' => 'dr.taken']);

    Livewire::actingAs($this->admin)
        ->test(Form::class)
        ->set('name', 'x')->set('username', 'dr.taken')->set('title', 'lecturer')->set('password', 'password123')
        ->call('save')
        ->assertHasErrors(['username' => 'unique']);
});

it('copies assignments from the previous term without duplicates', function () {

    $key = $this->world['year']->id.':'.Semester::SECOND->value;

    Livewire::actingAs($this->admin)->test(CourseAssignments::class, ['termKey' => $key])
        ->set('termKey', $key)
        ->call('copyFromPreviousTerm')
        ->call('copyFromPreviousTerm');

    expect(CourseInstructor::where('semester', Semester::SECOND->value)->count())->toBe(1);
});

it('lets the admin toggle course downloads and per-file overrides', function () {
    $world = $this->world;
    $material = platformMaterial($world);
    $admin = $this->admin;

    expect($material->fresh()->isDownloadable())->toBeFalse();

    Livewire::actingAs($admin)->test(AdminMaterials::class)->call('toggleCourseDownloads', $world['course']->id);
    expect($material->fresh()->isDownloadable())->toBeTrue();

    Livewire::actingAs($admin)->test(AdminMaterials::class)->call('setPolicy', $material->id, 'deny');
    expect($material->fresh()->isDownloadable())->toBeFalse();
});

it('refuses an instructor username already used by an academic advisor, so the shared login stays unambiguous', function () {
    \App\Models\AcademicAdvisor::factory()->create(['username' => 'shared.name']);

    Livewire::actingAs($this->admin)
        ->test(Form::class)
        ->set('name', 'x')->set('username', 'shared.name')->set('title', 'lecturer')->set('password', 'password123')
        ->call('save')
        ->assertHasErrors(['username' => 'unique']);
});
