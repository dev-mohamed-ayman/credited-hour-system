<?php

use App\Enums\ExamAttemptStatus;
use App\Enums\ExamViolationType;
use App\Enums\Semester;
use App\Livewire\Instructor\Exam\AttemptShow;
use App\Livewire\Instructor\Exam\Form as ExamForm;
use App\Livewire\Student\Platform\ExamRoom;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Services\Platform\ExamAttemptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->world = platformWorld();
    seedQuestionBank($this->world['course'], 20);
    $this->exam = Exam::factory()->create([
        'course_id' => $this->world['course']->id,
        'year_id' => $this->world['year']->id,
        'semester' => Semester::FIRST,
        'instructor_id' => $this->world['instructor']->id,
        'questions_count' => 5,
        'max_violations' => 3,
    ]);
    $this->service = app(ExamAttemptService::class);
});

function startAttemptThroughRoom(): ExamAttempt
{
    Livewire::test(ExamRoom::class, ['exam' => test()->exam->id])->call('start');

    return ExamAttempt::firstOrFail();
}

it('logs counted violations and auto-submits once the limit is reached', function () {
    $this->actingAs($this->world['student'], 'student');
    $attempt = startAttemptThroughRoom();
    $item = $attempt->questions()->first();

    $room = Livewire::test(ExamRoom::class, ['exam' => $this->exam->id])->call('select', $item->id, $item->correct_option_id);

    $this->travel(5)->seconds();
    expect($room->call('reportViolation', 'tab_hidden')->effects['returns'][0])
        ->toMatchArray(['ok' => true, 'violations' => 1, 'limit' => 3, 'finished' => false]);

    $this->travel(5)->seconds();
    $room->call('reportViolation', 'window_blur');
    $this->travel(5)->seconds();
    expect($room->call('reportViolation', 'screenshot_key')->effects['returns'][0])->toMatchArray(['violations' => 3, 'finished' => true]);

    $attempt->refresh();
    expect($attempt->status)->toBe(ExamAttemptStatus::TERMINATED)
        ->and($attempt->correct_count)->toBe(1)
        ->and($attempt->events()->where('counted', true)->count())->toBe(3);
});

it('collapses bursts and does not count informational events', function () {
    $attempt = $this->service->start($this->exam, $this->world['student'], 'device-a');

    $this->service->recordViolation($attempt, ExamViolationType::WINDOW_BLUR);
    $this->service->recordViolation($attempt, ExamViolationType::TAB_HIDDEN);
    $this->service->recordViolation($attempt, ExamViolationType::FULLSCREEN_EXIT);
    $this->service->recordViolation($attempt, ExamViolationType::MULTIPLE_SCREENS);
    $this->travel(10)->seconds();
    $this->service->recordViolation($attempt, ExamViolationType::MULTIPLE_SCREENS);

    $attempt->refresh();
    expect($attempt->focus_lost_count)->toBe(1)
        ->and($attempt->status)->toBe(ExamAttemptStatus::IN_PROGRESS)
        ->and($attempt->events()->pluck('type')->all())->toBe([
            ExamViolationType::WINDOW_BLUR,
            ExamViolationType::FULLSCREEN_EXIT,
            ExamViolationType::MULTIPLE_SCREENS,
        ]);
});

it('only records violations when the exam has no limit', function () {
    $this->exam->update(['max_violations' => null]);
    $attempt = $this->service->start($this->exam, $this->world['student'], 'device-a');

    foreach (range(1, 5) as $ignored) {
        $this->travel(5)->seconds();
        $this->service->recordViolation($attempt, ExamViolationType::TAB_HIDDEN);
    }

    expect($attempt->fresh()->focus_lost_count)->toBe(5)
        ->and($attempt->fresh()->status)->toBe(ExamAttemptStatus::IN_PROGRESS);
});

it('ignores unknown types, other devices and finished attempts', function () {
    $this->actingAs($this->world['student'], 'student');
    $attempt = startAttemptThroughRoom();

    expect(Livewire::test(ExamRoom::class, ['exam' => $this->exam->id])->call('reportViolation', 'nonsense')->effects['returns'][0]['ok'])->toBeFalse();

    $attempt->forceFill(['session_token' => 'another-device'])->save();
    Livewire::test(ExamRoom::class, ['exam' => $this->exam->id])->call('reportViolation', 'tab_hidden');

    $this->service->submit($attempt->fresh());
    $this->service->recordViolation($attempt->fresh(), ExamViolationType::TAB_HIDDEN);

    expect($attempt->events()->count())->toBe(0)
        ->and($attempt->fresh()->status)->toBe(ExamAttemptStatus::SUBMITTED);
});

it('passes the proctoring settings to the exam room and lobby', function () {
    $this->actingAs($this->world['student'], 'student');

    $this->get(route('student.exams.take', $this->exam->id))->assertSee('3 مخالفات')->assertSee('وضع ملء الشاشة');

    startAttemptThroughRoom();

    $this->get(route('student.exams.take', $this->exam->id))
        ->assertSuccessful()
        ->assertSee('requireFullscreen: true', false)
        ->assertSee('limit: 3', false)
        ->assertSee('pfx-watermark', false);
});

it('shows the monitoring log to the instructor', function () {
    $attempt = $this->service->start($this->exam, $this->world['student'], 'device-a');
    $this->service->recordViolation($attempt, ExamViolationType::SCREENSHOT_KEY);
    $this->service->submit($attempt->fresh());

    Livewire::actingAs($this->world['instructor'], 'instructor')
        ->test(AttemptShow::class, ['attempt' => $attempt->id])
        ->assertSee('سجل المراقبة')
        ->assertSee(ExamViolationType::SCREENSHOT_KEY->label())
        ->assertSee('1 مخالفة من 3');
});

it('saves the proctoring settings from the exam form', function () {
    $this->actingAs($this->world['instructor'], 'instructor');

    Livewire::test(ExamForm::class, ['course' => $this->world['course']->id])
        ->assertSet('max_violations', '3')
        ->assertSet('require_fullscreen', true)
        ->set('title', 'اختبار محمي')
        ->set('starts_at', now()->addDay()->format('Y-m-d\TH:i'))
        ->set('ends_at', now()->addDay()->addHours(2)->format('Y-m-d\TH:i'))
        ->set('questions_count', 5)
        ->set('max_violations', '0')
        ->call('save', true)
        ->assertHasErrors('max_violations')
        ->set('max_violations', '')
        ->set('require_fullscreen', false)
        ->call('save', true)
        ->assertHasNoErrors();

    $exam = Exam::where('title', 'اختبار محمي')->firstOrFail();
    expect($exam->max_violations)->toBeNull()->and($exam->require_fullscreen)->toBeFalse();
});
