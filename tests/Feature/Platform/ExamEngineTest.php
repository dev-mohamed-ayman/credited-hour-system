<?php

use App\Enums\ExamAttemptStatus;
use App\Enums\ExamResultVisibility;
use App\Enums\Semester;
use App\Enums\Student\StudentStatus;
use App\Exceptions\ExamAccessException;
use App\Livewire\Instructor\Exam\Form as ExamForm;
use App\Livewire\Student\Platform\ExamRoom;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\Student;
use App\Services\Platform\ExamAttemptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->world = platformWorld();
    seedQuestionBank($this->world['course'], 30);
    $this->exam = Exam::factory()->create([
        'course_id' => $this->world['course']->id,
        'year_id' => $this->world['year']->id,
        'semester' => Semester::FIRST,
        'instructor_id' => $this->world['instructor']->id,
        'questions_count' => 10,
        'total_marks' => 20,
    ]);
    $this->service = app(ExamAttemptService::class);
});

it('draws the configured number of distinct active questions for each student', function () {
    Question::query()->limit(5)->update(['is_active' => false]);
    $inactive = Question::where('is_active', false)->pluck('id');

    $attempt = $this->service->start($this->exam, $this->world['student'], 'device-a');
    $drawn = $attempt->questions()->pluck('question_id');

    expect($drawn)->toHaveCount(10)
        ->and($drawn->unique())->toHaveCount(10)
        ->and($drawn->intersect($inactive))->toBeEmpty()
        ->and($attempt->expires_at->diffInMinutes($attempt->started_at, true))->toEqual(30);
});

it('gives different students different question sets', function () {
    $sets = collect(range(1, 4))->map(function ($index) {
        $student = Student::factory()->create();
        platformRegister($student, $this->world['year'], [$this->world['course']]);

        return $this->service->start($this->exam, $student, 'device-'.$index)->questions()->pluck('question_id')->sort()->values()->all();
    });

    expect($sets->unique(fn ($set) => implode(',', $set))->count())->toBeGreaterThan(1);
});

it('never sends the correct answer to the browser', function () {
    $attempt = $this->service->start($this->exam, $this->world['student'], 'device-a');
    $correctIds = $attempt->questions()->pluck('correct_option_id');

    expect($attempt->questions()->first()->toArray())->not->toHaveKey('correct_option_id')
        ->and($attempt->questions()->first()->snapshot['options'][0])->toHaveKeys(['id', 'body'])
        ->and($attempt->questions()->first()->snapshot['options'][0])->not->toHaveKey('is_correct');

    $html = $this->actingAs($this->world['student'], 'student')->get(route('student.exams.take', $this->exam->id))->assertSuccessful()->getContent();

    expect($html)->not->toContain('correct_option_id')
        ->and($html)->not->toContain('is_correct');
});

it('rejects starting before the window, after it, or twice', function () {
    $this->exam->update(['starts_at' => now()->addHour(), 'ends_at' => now()->addHours(3)]);
    expect(fn () => $this->service->start($this->exam->fresh(), $this->world['student'], 'a'))->toThrow(ExamAccessException::class);

    $this->exam->update(['starts_at' => now()->subHours(3), 'ends_at' => now()->subHour()]);
    expect(fn () => $this->service->start($this->exam->fresh(), $this->world['student'], 'a'))->toThrow(ExamAccessException::class);

    $this->exam->update(['starts_at' => now()->subHour(), 'ends_at' => now()->addHour()]);
    $first = $this->service->start($this->exam->fresh(), $this->world['student'], 'a');
    $again = $this->service->start($this->exam->fresh(), $this->world['student'], 'a');

    expect($again->id)->toBe($first->id)->and(ExamAttempt::count())->toBe(1);
});

it('refuses to start when the bank is too small', function () {
    $this->exam->update(['questions_count' => 50]);

    expect(fn () => $this->service->start($this->exam->fresh(), $this->world['student'], 'a'))
        ->toThrow(ExamAccessException::class, 'الامتحان غير جاهز');
});

it('caps the attempt at the exam end time', function () {
    $this->exam->update(['ends_at' => now()->addMinutes(10)]);

    $attempt = $this->service->start($this->exam->fresh(), $this->world['student'], 'a');

    expect($attempt->remainingSeconds())->toBeLessThanOrEqual(600);
});

it('grades correctly and scales to the total marks', function () {
    $attempt = $this->service->start($this->exam, $this->world['student'], 'a');
    $items = $attempt->questions()->get();

    foreach ($items->take(7) as $item) {
        $this->service->answer($attempt, $item->id, $item->correct_option_id);
    }
    $wrong = $items->get(7);
    $this->service->answer($attempt, $wrong->id, collect($wrong->options())->pluck('id')->first(fn ($id) => $id !== $wrong->correct_option_id));

    $graded = $this->service->submit($attempt);

    expect($graded->status)->toBe(ExamAttemptStatus::SUBMITTED)
        ->and($graded->correct_count)->toBe(7)
        ->and((float) $graded->score)->toBe(14.0);
});

it('rejects answers after the time is up and auto-submits', function () {
    $attempt = $this->service->start($this->exam, $this->world['student'], 'a');
    $item = $attempt->questions()->first();

    $this->travel(31)->minutes();

    expect(fn () => $this->service->answer($attempt->fresh(), $item->id, $item->correct_option_id))->toThrow(ExamAccessException::class);
    expect($attempt->fresh()->status)->toBe(ExamAttemptStatus::EXPIRED);
});

it('rejects options that do not belong to the question', function () {
    $attempt = $this->service->start($this->exam, $this->world['student'], 'a');
    [$first, $second] = $attempt->questions()->take(2)->get()->all();

    expect(fn () => $this->service->answer($attempt, $first->id, $second->correct_option_id))->toThrow(ExamAccessException::class);
});

it('closes abandoned attempts from the scheduler', function () {
    $this->service->start($this->exam, $this->world['student'], 'a');
    $this->travel(40)->minutes();

    $this->artisan('exams:close-expired')->assertSuccessful();

    expect(ExamAttempt::first()->status)->toBe(ExamAttemptStatus::EXPIRED);
});

it('locks a second device until the student continues there', function () {
    $attempt = $this->service->start($this->exam, $this->world['student'], 'device-a');
    $this->service->start($this->exam, $this->world['student'], 'device-b');

    expect($attempt->fresh()->device_switches)->toBe(1)
        ->and($attempt->fresh()->session_token)->toBe('device-b');
});

it('honours the three result visibility modes', function () {
    $attempt = $this->service->start($this->exam, $this->world['student'], 'a');
    $this->service->submit($attempt);

    $this->exam->update(['result_visibility' => ExamResultVisibility::IMMEDIATE]);
    expect($this->exam->fresh()->resultsVisible())->toBeTrue();

    $this->exam->update(['result_visibility' => ExamResultVisibility::AFTER_CLOSE]);
    expect($this->exam->fresh()->resultsVisible())->toBeFalse();

    $this->exam->update(['result_visibility' => ExamResultVisibility::MANUAL]);
    expect($this->exam->fresh()->resultsVisible())->toBeFalse();

    $this->exam->update(['results_released_at' => now()]);
    expect($this->exam->fresh()->resultsVisible())->toBeTrue();

    $this->exam->update(['result_visibility' => ExamResultVisibility::AFTER_CLOSE, 'results_released_at' => null]);
    $this->actingAs($this->world['student'], 'student')
        ->get(route('student.exams.take', $this->exam->id))
        ->assertSuccessful()
        ->assertSee('ستظهر النتيجة بعد انتهاء موعد الامتحان')
        ->assertDontSee('أجبت إجابة صحيحة');
});

it('runs a full attempt through the Livewire exam room', function () {
    $this->actingAs($this->world['student'], 'student');

    Livewire::test(ExamRoom::class, ['exam' => $this->exam->id])
        ->assertSee('ابدأ الامتحان')
        ->call('start')
        ->assertRedirect(route('student.exams.take', $this->exam->id));

    $attempt = ExamAttempt::firstOrFail();
    $item = $attempt->questions()->first();

    $component = Livewire::test(ExamRoom::class, ['exam' => $this->exam->id])
        ->call('select', $item->id, $item->correct_option_id)
        ->call('toggleFlag', $item->id);

    expect($item->fresh()->selected_option_id)->toBe($item->correct_option_id)
        ->and($item->fresh()->flagged)->toBeTrue();

    $component->call('submit')->assertRedirect(route('student.exams.take', $this->exam->id));

    expect($attempt->fresh()->status)->toBe(ExamAttemptStatus::SUBMITTED)
        ->and($attempt->fresh()->correct_count)->toBe(1);
});

it('blocks read-only students and unregistered students from exams', function () {
    $this->world['student']->update(['status' => StudentStatus::GRADUATED]);

    $this->actingAs($this->world['student'], 'student')->get(route('student.exams.take', $this->exam->id))->assertRedirect();

    $stranger = Student::factory()->create();
    $this->actingAs($stranger, 'student')->get(route('student.exams.take', $this->exam->id))->assertRedirect(route('student.exams.index'));
});

it('lets the instructor reset an attempt so the student can re-enter', function () {
    $attempt = $this->service->start($this->exam, $this->world['student'], 'a');
    $this->service->submit($attempt);

    Livewire::actingAs($this->world['instructor'], 'instructor')
        ->test(\App\Livewire\Instructor\Exam\Results::class, ['exam' => $this->exam->id])
        ->call('resetAttempt', $attempt->id);

    expect(ExamAttempt::count())->toBe(0);
});

it('validates exam settings against the bank and the time window', function () {
    $this->actingAs($this->world['instructor'], 'instructor');

    Livewire::test(ExamForm::class, ['course' => $this->world['course']->id])
        ->set('title', 'اختبار')
        ->set('starts_at', now()->addDay()->format('Y-m-d\TH:i'))
        ->set('ends_at', now()->addDay()->addMinutes(20)->format('Y-m-d\TH:i'))
        ->set('duration_minutes', 30)
        ->set('questions_count', 10)
        ->call('save', true)
        ->assertHasErrors('duration_minutes');

    Livewire::test(ExamForm::class, ['course' => $this->world['course']->id])
        ->set('title', 'اختبار')
        ->set('starts_at', now()->addDay()->format('Y-m-d\TH:i'))
        ->set('ends_at', now()->addDay()->addHours(2)->format('Y-m-d\TH:i'))
        ->set('duration_minutes', 30)
        ->set('questions_count', 100)
        ->call('save', true)
        ->assertHasErrors('questions_count');

    Livewire::test(ExamForm::class, ['course' => $this->world['course']->id])
        ->set('title', 'اختبار نهائي')
        ->set('starts_at', now()->addDay()->format('Y-m-d\TH:i'))
        ->set('ends_at', now()->addDay()->addHours(2)->format('Y-m-d\TH:i'))
        ->set('duration_minutes', 30)
        ->set('questions_count', 20)
        ->call('save', true)
        ->assertHasNoErrors()
        ->assertRedirect();

    expect(Exam::where('title', 'اختبار نهائي')->first()?->isPublished())->toBeTrue();
});

it('freezes the paper settings once students have started', function () {
    $this->service->start($this->exam, $this->world['student'], 'a');
    $this->actingAs($this->world['instructor'], 'instructor');

    Livewire::test(ExamForm::class, ['exam' => $this->exam->id])
        ->assertSet('locked', true)
        ->set('questions_count', 3)
        ->set('ends_at', $this->exam->ends_at->copy()->addHour()->format('Y-m-d\TH:i'))
        ->call('save', false)
        ->assertHasNoErrors();

    expect($this->exam->fresh()->questions_count)->toBe(10);
});

/**
 * Sit one attempt answering the given number of questions correctly.
 */
function sitAttempt(ExamAttemptService $service, Exam $exam, Student $student, int $correct): ExamAttempt
{
    $attempt = $service->start($exam->fresh(), $student, 'device-a');

    foreach ($attempt->questions()->get()->take($correct) as $item) {
        $service->answer($attempt, $item->id, $item->correct_option_id);
    }

    return $service->submit($attempt);
}

it('allows a single attempt by default', function () {
    sitAttempt($this->service, $this->exam, $this->world['student'], 5);

    expect(fn () => $this->service->start($this->exam->fresh(), $this->world['student'], 'device-a'))
        ->toThrow(ExamAccessException::class, 'استنفدت عدد المحاولات')
        ->and(ExamAttempt::count())->toBe(1);
});

it('lets each student sit the exam as many times as the instructor allows, with fresh numbering', function () {
    $this->exam->update(['max_attempts' => 2]);

    $first = sitAttempt($this->service, $this->exam, $this->world['student'], 3);
    $second = sitAttempt($this->service, $this->exam, $this->world['student'], 8);

    expect($first->attempt_number)->toBe(1)
        ->and($second->attempt_number)->toBe(2)
        ->and($this->service->remainingAttempts($this->exam->fresh(), $this->world['student']))->toBe(0);

    expect(fn () => $this->service->start($this->exam->fresh(), $this->world['student'], 'device-a'))
        ->toThrow(ExamAccessException::class, 'استنفدت عدد المحاولات');
});

it('resumes an open attempt instead of starting another one', function () {
    $this->exam->update(['max_attempts' => 3]);

    $first = $this->service->start($this->exam->fresh(), $this->world['student'], 'device-a');
    $again = $this->service->start($this->exam->fresh(), $this->world['student'], 'device-a');

    expect($again->id)->toBe($first->id)->and(ExamAttempt::count())->toBe(1);
});

it('counts the highest score in the results and the lobby', function () {
    $this->exam->update(['max_attempts' => 3]);

    sitAttempt($this->service, $this->exam, $this->world['student'], 8);
    $low = sitAttempt($this->service, $this->exam, $this->world['student'], 2);

    $counted = app(\App\Services\Platform\ExamReportService::class)->countedAttempts($this->exam->fresh());
    $summary = app(\App\Services\Platform\ExamReportService::class)->summary($this->exam->fresh(), $counted);

    expect($counted)->toHaveCount(1)
        ->and((float) $counted->first()->score)->toBe(16.0)
        ->and($summary['started'])->toBe(1)
        ->and($summary['average'])->toBe(16.0);

    Livewire::actingAs($this->world['student'], 'student')
        ->test(ExamRoom::class, ['exam' => $this->exam->id])
        ->assertSee('16')
        ->assertSee('يُحتسب لك أعلى درجة')
        ->assertSee('ابدأ المحاولة رقم 3')
        ->call('start')
        ->assertRedirect(route('student.exams.take', $this->exam->id));

    expect(ExamAttempt::orderByDesc('attempt_number')->first()->attempt_number)->toBe(3)
        ->and($low->attempt_number)->toBe(2);
});

it('hides the answer review while the student can still retake', function () {
    $this->exam->update(['max_attempts' => 2, 'show_correct_answers' => true]);
    sitAttempt($this->service, $this->exam, $this->world['student'], 4);

    Livewire::actingAs($this->world['student'], 'student')
        ->test(ExamRoom::class, ['exam' => $this->exam->id])
        ->assertDontSee('مراجعة الإجابات');

    sitAttempt($this->service, $this->exam, $this->world['student'], 6);

    Livewire::actingAs($this->world['student'], 'student')
        ->test(ExamRoom::class, ['exam' => $this->exam->id])
        ->assertSee('مراجعة الإجابات')
        ->assertSee('استنفدت كل المحاولات');
});

it('lists an exam as available again while attempts remain', function () {
    $this->exam->update(['max_attempts' => 2]);
    sitAttempt($this->service, $this->exam, $this->world['student'], 4);

    $this->actingAs($this->world['student'], 'student')
        ->get(route('student.exams.index'))
        ->assertSuccessful()
        ->assertSee('محاولة جديدة');
});

it('saves the attempts limit and only lets it grow once students have started', function () {
    $this->actingAs($this->world['instructor'], 'instructor');

    Livewire::test(ExamForm::class, ['exam' => $this->exam->id])
        ->set('max_attempts', 3)
        ->call('save', false)
        ->assertHasNoErrors();
    expect($this->exam->fresh()->max_attempts)->toBe(3);

    $this->service->start($this->exam->fresh(), $this->world['student'], 'a');

    Livewire::test(ExamForm::class, ['exam' => $this->exam->id])
        ->set('max_attempts', 2)
        ->call('save', false)
        ->assertHasErrors('max_attempts');

    Livewire::test(ExamForm::class, ['exam' => $this->exam->id])
        ->set('max_attempts', 5)
        ->call('save', false)
        ->assertHasNoErrors();
    expect($this->exam->fresh()->max_attempts)->toBe(5);
});

it('counts students, not attempts, on the instructor exam list', function () {
    $this->exam->update(['max_attempts' => 2]);
    sitAttempt($this->service, $this->exam, $this->world['student'], 4);
    sitAttempt($this->service, $this->exam, $this->world['student'], 6);

    $this->actingAs($this->world['instructor'], 'instructor')
        ->get(route('instructor.courses.exams', $this->world['course']->id))
        ->assertSuccessful()
        ->assertSee('1 سلّم')
        ->assertDontSee('2 سلّم');
});

it('shows each attempt start and submission time in the results table', function () {
    $this->travelTo(now()->setTime(10, 15, 30));
    $this->exam->update(['starts_at' => now()->subHour(), 'ends_at' => now()->addHours(2)]);
    $attempt = $this->service->start($this->exam->fresh(), $this->world['student'], 'a');
    $this->travelTo(now()->setTime(10, 40, 5));
    $this->service->submit($attempt);

    Livewire::actingAs($this->world['instructor'], 'instructor')
        ->test(\App\Livewire\Instructor\Exam\Results::class, ['exam' => $this->exam->id])
        ->assertSee('البداية')
        ->assertSee('التسليم')
        ->assertSee(arDate($attempt->fresh()->started_at, 'g:i:s A'))
        ->assertSee(arDate($attempt->fresh()->submitted_at, 'g:i:s A'));

    expect(arDate($attempt->fresh()->started_at, 'g:i:s A'))->toContain('10:15:30')
        ->and(arDate($attempt->fresh()->submitted_at, 'g:i:s A'))->toContain('10:40:05');
});
