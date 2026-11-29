<?php

use App\Models\CourseMaterial;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Instructor;
use App\Models\Question;
use App\Models\Student;
use Database\Seeders\PlatformDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('seeds a complete, re-runnable platform demo', function () {
    Storage::fake('local');

    $this->seed(PlatformDemoSeeder::class);
    $this->seed(PlatformDemoSeeder::class);

    expect(Instructor::count())->toBe(3)
        ->and(Question::count())->toBe(48)
        ->and(Exam::count())->toBe(5)
        ->and(ExamAttempt::count())->toBeGreaterThan(0)
        ->and(CourseMaterial::count())->toBeGreaterThanOrEqual(11);

    $material = CourseMaterial::first();
    expect(Storage::disk('local')->get($material->file_path))->toStartWith('%PDF-1.4');

    $student = Student::where('username', 'CS250099')->firstOrFail();
    $this->actingAs($student, 'student')->get(route('student.courses.index'))->assertRedirect(route('student.surveys'));
    $this->get(route('student.surveys'))->assertSuccessful()->assertSee('تقييم منتصف الترم');

    \App\Models\Survey::query()->update(['is_active' => false]);
    $this->get(route('student.courses.index'))->assertSuccessful()->assertSee('مقدمة في البرمجة');
    $this->get(route('student.exams.index'))->assertSuccessful()->assertSee('اختبار قصير (1)');
});
