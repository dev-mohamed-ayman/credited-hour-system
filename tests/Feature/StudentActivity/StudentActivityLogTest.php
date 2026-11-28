<?php

use App\Enums\Student\StudentActivityEvent;
use App\Livewire\Admin\StudentActivity\Index;
use App\Models\Grade;
use App\Models\Registration;
use App\Models\RegistrationCourse;
use App\Models\Student;
use App\Models\StudentActivity;
use App\Models\User;
use App\Services\ResultUploadService;
use App\Support\PermissionCatalog;
use Database\Seeders\PermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionsSeeder::class);
    $this->world = billingWorld();
    $this->student = $this->world['student'];
    $this->admin = $this->world['admin'];
    $this->admin->givePermissionTo(PermissionCatalog::forModule('student_activities'));
});

it('logs student creation without a causer when nobody is signed in', function () {
    $activity = StudentActivity::query()->where('student_id', $this->student->id)->sole();

    expect($activity->event)->toBe(StudentActivityEvent::CREATED)
        ->and($activity->subject_type)->toBe(Student::class)
        ->and($activity->causer_id)->toBeNull()
        ->and($activity->properties['attributes']['username'])->toBe('CS250001')
        ->and($activity->properties['attributes']['password'])->toBe(StudentActivity::HIDDEN_VALUE);
});

it('records who changed which student fields with old and new values', function () {
    $this->actingAs($this->admin);

    $this->student->update(['name' => 'اسم جديد', 'phone' => '0100', 'plain_password' => 'secret']);

    $activity = StudentActivity::query()->where('event', StudentActivityEvent::UPDATED)->sole();

    expect($activity->student_id)->toBe($this->student->id)
        ->and($activity->causer_type)->toBe(User::class)
        ->and($activity->causer_id)->toBe($this->admin->id)
        ->and($activity->causer_name)->toBe($this->admin->name)
        ->and($activity->properties['old'])->toMatchArray(['name' => 'طالب تجريبي', 'phone' => null, 'plain_password' => StudentActivity::HIDDEN_VALUE])
        ->and($activity->properties['attributes'])->toMatchArray(['name' => 'اسم جديد', 'phone' => '0100', 'plain_password' => StudentActivity::HIDDEN_VALUE])
        ->and($activity->properties['attributes'])->not->toHaveKey('updated_at');
});

it('records the student as causer when the student acts from the portal', function () {
    $this->actingAs($this->student, 'student');

    $this->student->update(['phone' => '0111']);

    expect(StudentActivity::query()->where('event', StudentActivityEvent::UPDATED)->sole())
        ->causer_type->toBe(Student::class)
        ->causer_id->toBe($this->student->id);
});

it('skips updates that change nothing but timestamps', function () {
    $this->student->touch();

    expect(StudentActivity::query()->where('event', StudentActivityEvent::UPDATED)->exists())->toBeFalse();
});

it('logs changes to registered courses against the owning student', function () {
    $registration = chargedRegistration($this->world, 1);
    $enrollment = $registration->courses()->sole();

    $enrollment->delete();

    $deleted = StudentActivity::query()
        ->where('subject_type', RegistrationCourse::class)
        ->where('event', StudentActivityEvent::DELETED)
        ->sole();

    expect($deleted->student_id)->toBe($this->student->id)
        ->and($deleted->properties['old']['course_id'])->toBe($this->world['courses']->first()->id)
        ->and(StudentActivity::query()->where('subject_type', Registration::class)->where('event', StudentActivityEvent::CREATED)->exists())->toBeTrue();
});

it('logs result uploads per student with the uploader', function () {
    seedResultScale();
    $enrollment = chargedRegistration($this->world, 1)->courses()->sole();
    $this->actingAs($this->admin);

    app(ResultUploadService::class)->save([[
        'registration_course_id' => $enrollment->id,
        'written_score' => 50,
        'coursework_score' => 40,
        'total_score' => 90,
        'exam_status' => null,
        'grade_id' => Grade::where('name', 'A')->value('id'),
        'note' => null,
    ]], $this->admin);

    $activity = StudentActivity::query()
        ->where('subject_type', RegistrationCourse::class)
        ->where('event', StudentActivityEvent::UPDATED)
        ->sole();

    expect($activity->student_id)->toBe($this->student->id)
        ->and($activity->causer_id)->toBe($this->admin->id)
        ->and((float) $activity->properties['attributes']['total_score'])->toBe(90.0)
        ->and($activity->changeRows(StudentActivity::referenceNames([$activity])))
        ->toContain(['label' => 'التقدير', 'old' => 'Pending', 'new' => 'A']);
});

it('forbids the activity log without permission', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('student-activities.index'))
        ->assertForbidden();
});

it('shows and filters the activity log', function () {
    $this->actingAs($this->admin);
    $this->student->update(['name' => 'اسم معدل']);

    $other = Student::create([
        'name' => 'طالب آخر',
        'certificate_type_id' => $this->student->certificate_type_id,
        'national_id' => '29901010101099',
        'username' => 'CS250099',
        'password' => bcrypt('password'),
        'plain_password' => 'password',
    ]);

    $this->get(route('student-activities.index'))->assertSuccessful()->assertSee('سجل حركات الطلاب');

    Livewire::test(Index::class)
        ->assertSee('اسم معدل')
        ->assertSee('طالب آخر')
        ->set('search', 'CS250099')
        ->assertSee('طالب آخر')
        ->assertDontSee('اسم معدل')
        ->set('search', '')
        ->set('event', StudentActivityEvent::UPDATED->value)
        ->assertSee($this->admin->name)
        ->assertDontSee('طالب آخر');

    Livewire::test(Index::class, ['studentId' => $other->id])
        ->assertSee('إضافة')
        ->assertDontSee('تعديل</span>', false)
        ->assertViewHas('activities', fn ($activities) => $activities->total() === 1);
});
