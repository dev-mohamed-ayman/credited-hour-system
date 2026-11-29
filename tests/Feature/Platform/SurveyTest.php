<?php

use App\Enums\Semester;
use App\Enums\Student\StudentStatus;
use App\Enums\SurveyQuestionType;
use App\Livewire\Admin\Survey\Form as SurveyForm;
use App\Livewire\Student\Platform\Surveys;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Models\User;
use App\Services\Platform\ExamAttemptService;
use App\Services\Platform\SurveyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->world = platformWorld();
    $this->survey = Survey::factory()->create(['year_id' => $this->world['year']->id, 'semester' => Semester::FIRST, 'title' => 'تقييم المادة']);
    $this->survey->courses()->attach($this->world['course']->id);
    $this->rating = $this->survey->questions()->create(['type' => SurveyQuestionType::RATING, 'body' => 'وضوح الشرح', 'is_required' => true, 'sort_order' => 1]);
    $this->choice = $this->survey->questions()->create(['type' => SurveyQuestionType::CHOICE, 'body' => 'الصعوبة', 'options' => ['سهلة', 'صعبة'], 'is_required' => true, 'sort_order' => 2]);
    $this->comment = $this->survey->questions()->create(['type' => SurveyQuestionType::TEXT, 'body' => 'اقتراحات', 'is_required' => false, 'sort_order' => 3]);
});

it('locks every student page until the pending surveys are answered', function () {
    $this->actingAs($this->world['student'], 'student');

    foreach (['student.dashboard', 'student.courses.index', 'student.timetable', 'student.status-statement'] as $route) {
        $this->get(route($route))->assertRedirect(route('student.surveys'));
    }

    $this->get(route('student.surveys'))->assertSuccessful()->assertSee('تقييم المادة')->assertSee($this->world['course']->name);
});

it('requires required answers, then unlocks the platform', function () {
    $this->actingAs($this->world['student'], 'student');

    Livewire::test(Surveys::class)
        ->call('submit')
        ->assertHasErrors(["answers.{$this->rating->id}", "answers.{$this->choice->id}"])
        ->call('rate', $this->rating->id, 4)
        ->set("answers.{$this->choice->id}", '1')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertRedirect(route('student.dashboard'));

    $response = SurveyResponse::firstOrFail();
    expect($response->answers()->where('survey_question_id', $this->rating->id)->value('rating'))->toBe(4)
        ->and($response->answers()->where('survey_question_id', $this->choice->id)->value('option_index'))->toBe(1)
        ->and($response->answers()->where('survey_question_id', $this->comment->id)->exists())->toBeFalse();

    $this->get(route('student.dashboard'))->assertSuccessful();
});

it('asks once per attached course and rejects invalid values', function () {
    $second = $this->world['courses']->last();
    $this->survey->courses()->attach($second->id);
    $this->world['registration']->courses()->create(['course_id' => $second->id, 'grade_id' => \App\Models\Grade::first()->id]);

    $service = app(SurveyService::class);
    expect($service->pendingFor($this->world['student']))->toHaveCount(2);

    expect(fn () => $service->submit($this->world['student'], $this->survey, $this->world['course'], [$this->rating->id => 9, $this->choice->id => 0]))
        ->toThrow(\Illuminate\Validation\ValidationException::class);

    $service->submit($this->world['student'], $this->survey, $this->world['course'], [$this->rating->id => 5, $this->choice->id => 0]);
    expect(app(SurveyService::class)->pendingFor($this->world['student']->fresh()))->toHaveCount(1);
});

it('ignores inactive, out-of-window, other-term and unrelated surveys', function (array $changes) {
    $this->survey->update($changes);

    expect(app(SurveyService::class)->hasPending($this->world['student']))->toBeFalse();
})->with([
    'inactive' => [['is_active' => false]],
    'not started' => [['starts_at' => now()->addDay()]],
    'ended' => [['ends_at' => now()->subMinute()]],
    'other term' => [['semester' => Semester::SECOND]],
]);

it('does not block students without approved registrations or read-only students', function () {
    $this->world['registration']->update(['status' => \App\Enums\RegistrationStatus::PENDING]);
    expect(app(SurveyService::class)->hasPending($this->world['student']))->toBeFalse();

    $this->world['registration']->update(['status' => \App\Enums\RegistrationStatus::APPROVED]);
    $this->world['student']->update(['status' => StudentStatus::GRADUATED]);
    expect(app(SurveyService::class)->hasPending($this->world['student']->fresh()))->toBeFalse();
});

it('never interrupts an exam already in progress', function () {
    seedQuestionBank($this->world['course'], 10);
    $exam = Exam::factory()->create(['course_id' => $this->world['course']->id, 'year_id' => $this->world['year']->id, 'semester' => Semester::FIRST, 'questions_count' => 5]);

    $this->survey->update(['is_active' => false]);
    $this->actingAs($this->world['student'], 'student');
    $this->get(route('student.exams.take', $exam->id))->assertSuccessful();
    session(['platform_exam_device' => 'device-1']);
    app(ExamAttemptService::class)->start($exam, $this->world['student'], 'device-1');

    $this->survey->update(['is_active' => true]);

    $this->get(route('student.exams.take', $exam->id))->assertSuccessful();
    $this->get(route('student.exams.index'))->assertRedirect(route('student.surveys'));
    expect(ExamAttempt::count())->toBe(1);
});

it('lets the admin build a survey and shows anonymous results', function () {
    $admin = grantWithDerivedPermissions(User::factory()->create(), ['surveys.view', 'surveys.create', 'surveys.edit']);

    Livewire::actingAs($admin)->test(SurveyForm::class)
        ->set('title', 'استبيان نهاية الترم')
        ->set('courseIds', [(string) $this->world['course']->id])
        ->set('is_active', true)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    $built = Survey::where('title', 'استبيان نهاية الترم')->firstOrFail();
    expect($built->questions()->count())->toBe(7)->and($built->courses()->count())->toBe(1);

    app(SurveyService::class)->submit($this->world['student'], $this->survey, $this->world['course'], [$this->rating->id => 4, $this->choice->id => 0, $this->comment->id => 'مادة ممتازة']);

    $this->actingAs($admin)->get(route('surveys.results', $this->survey))
        ->assertSuccessful()
        ->assertSee('مادة ممتازة')
        ->assertSee('4')
        ->assertDontSee($this->world['student']->name);

    $this->get(route('surveys.index'))->assertSuccessful()->assertSee('تقييم المادة');
});

it('locks the questions once students have answered', function () {
    app(SurveyService::class)->submit($this->world['student'], $this->survey, $this->world['course'], [$this->rating->id => 4, $this->choice->id => 0]);
    $admin = grantWithDerivedPermissions(User::factory()->create(), ['surveys.view', 'surveys.edit']);

    Livewire::actingAs($admin)->test(SurveyForm::class, ['survey' => $this->survey])
        ->assertSet('locked', true)
        ->call('removeQuestion', 0)
        ->set('title', 'عنوان جديد')
        ->call('save')
        ->assertHasNoErrors();

    expect($this->survey->fresh()->title)->toBe('عنوان جديد')
        ->and($this->survey->questions()->count())->toBe(3)
        ->and(SurveyResponse::count())->toBe(1);
});

it('shows course results to the instructor only when allowed', function () {
    app(SurveyService::class)->submit($this->world['student'], $this->survey, $this->world['course'], [$this->rating->id => 5, $this->choice->id => 0]);
    $this->actingAs($this->world['instructor'], 'instructor');

    $this->get(route('instructor.courses.surveys', $this->world['course']))->assertSuccessful()->assertSee('لا توجد نتائج استبيانات متاحة');

    $this->survey->update(['show_results_to_instructors' => true]);
    $this->get(route('instructor.courses.surveys', $this->world['course']))->assertSuccessful()->assertSee('تقييم المادة')->assertSee('وضوح الشرح');
});
