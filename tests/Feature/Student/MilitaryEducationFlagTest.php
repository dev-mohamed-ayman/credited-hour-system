<?php

use App\Models\Student;
use App\Models\StudentDiscount;
use App\Support\PermissionCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('drops the military education courses and keeps only the student flag', function () {
    expect(Schema::hasTable('military_education_courses'))->toBeFalse()
        ->and(Schema::hasTable('military_education_enrollments'))->toBeFalse()
        ->and(Schema::hasTable('military_education'))->toBeFalse()
        ->and(Schema::hasColumn('settings', 'military_education_default_fee'))->toBeFalse()
        ->and(Schema::hasColumn('students', 'military_education_passed'))->toBeTrue()
        ->and(Route::has('military-education-courses.index'))->toBeFalse();
});

it('no longer offers military education permissions or fee sections', function () {
    expect(PermissionCatalog::all())
        ->not->toContain('military_education.view')
        ->not->toContain('fee_issuance.section.military_fees')
        ->toContain('students.toggle_military');
});

it('stores whether the student passed military education', function () {
    $student = Student::factory()->create(['military_education_passed' => false]);

    $student->update(['military_education_passed' => true]);

    expect($student->fresh()->military_education_passed)->toBeTrue();
});

it('does not apply discounts to military education fees anymore', function () {
    $discount = new StudentDiscount(['scope' => 'any']);

    expect($discount->appliesTo('military_education'))->toBeFalse()
        ->and($discount->appliesTo('registration'))->toBeTrue();
});
