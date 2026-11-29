<?php

use App\Enums\DayOfWeek;
use App\Enums\Semester;
use App\Enums\Student\StudentStatus;
use App\Models\Exam;
use App\Models\LectureSchedule;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    $this->world = platformWorld();
});

it('renders every student platform page', function (string $route) {
    $this->actingAs($this->world['student'], 'student')
        ->get(route($route))
        ->assertSuccessful()
        ->assertSee('منصة الطالب');
})->with([
    'student.dashboard', 'student.courses.index', 'student.timetable', 'student.exams.index',
    'student.status-statement', 'student.course-registrations.index', 'student.registration-records.index',
    'student.change-password', 'student.exam-schedule',
]);

it('renders the course page and the home feed with content', function () {
    platformMaterial($this->world, ['title' => 'مذكرة الفصل الأول']);
    seedQuestionBank($this->world['course'], 5);
    Exam::factory()->create(['course_id' => $this->world['course']->id, 'year_id' => $this->world['year']->id, 'semester' => Semester::FIRST, 'title' => 'اختبار قصير']);

    $this->actingAs($this->world['student'], 'student');

    $this->get(route('student.dashboard'))->assertSuccessful()->assertSee('مذكرة الفصل الأول')->assertSee('اختبار قصير');
    $this->get(route('student.courses.index'))->assertSuccessful()->assertSee($this->world['course']->name)->assertSee('1 جديد');
    $this->get(route('student.courses.show', [$this->world['course']->id, 'tab' => 'exams']))->assertSuccessful()->assertSee('اختبار قصير');
    $this->get(route('student.exams.index'))->assertSuccessful()->assertSee('اختبار قصير')->assertSee('ابدأ الامتحان');
});

it('shows read-only students only their dashboard and status statement', function () {
    $this->world['student']->update(['status' => StudentStatus::GRADUATED]);

    $this->actingAs($this->world['student'], 'student')
        ->get(route('student.dashboard'))
        ->assertSuccessful()
        ->assertDontSee(route('student.courses.index'))
        ->assertDontSee(route('student.exams.index'));

    $this->get(route('student.courses.index'))->assertRedirect(route('student.dashboard'));
});

it('shows each student only the lectures of their section and approved courses', function () {
    $venue = Venue::factory()->create();
    $this->world['student']->forceFill(['section_number' => 2])->saveQuietly();
    [$mine, $other] = [$this->world['courses']->first(), $this->world['courses']->last()];

    LectureSchedule::create(['course_id' => $mine->id, 'venue_id' => $venue->id, 'year_id' => $this->world['year']->id, 'day' => DayOfWeek::SUNDAY, 'start_time' => '09:00', 'end_time' => '10:30', 'section_numbers' => [1, 2]]);
    LectureSchedule::create(['course_id' => $mine->id, 'venue_id' => $venue->id, 'year_id' => $this->world['year']->id, 'day' => DayOfWeek::MONDAY, 'start_time' => '11:00', 'end_time' => '12:00', 'section_numbers' => [3]]);
    LectureSchedule::create(['course_id' => $other->id, 'venue_id' => $venue->id, 'year_id' => $this->world['year']->id, 'day' => DayOfWeek::TUESDAY, 'start_time' => '13:00', 'end_time' => '14:00', 'section_numbers' => [2]]);

    $lectures = app(\App\Services\Platform\TimetableService::class)->forStudent($this->world['student']->fresh(), \App\Support\AcademicTerm::current());

    expect($lectures)->toHaveCount(1)
        ->and($lectures->first()->day)->toBe(DayOfWeek::SUNDAY);

    $this->actingAs($this->world['student'], 'student')->get(route('student.timetable'))->assertSuccessful()->assertSee($mine->name)->assertSee('9:00 ص');
});

it('renders every instructor page', function (string $route, bool $withCourse) {
    $this->actingAs($this->world['instructor'], 'instructor')
        ->get(route($route, $withCourse ? [$this->world['course']->id] : []))
        ->assertSuccessful()
        ->assertSee('منصة الدكتور');
})->with([
    ['instructor.home', false], ['instructor.timetable', false], ['instructor.change-password', false],
    ['instructor.courses.materials', true], ['instructor.courses.questions', true], ['instructor.courses.exams', true],
    ['instructor.courses.students', true], ['instructor.exams.create', true],
]);

it('renders instructor exam results, attempt details and the Excel export', function () {
    seedQuestionBank($this->world['course'], 10);
    $exam = Exam::factory()->create(['course_id' => $this->world['course']->id, 'year_id' => $this->world['year']->id, 'semester' => Semester::FIRST, 'questions_count' => 5]);
    $service = app(\App\Services\Platform\ExamAttemptService::class);
    $attempt = $service->start($exam, $this->world['student'], 'a');
    $item = $attempt->questions()->first();
    $service->answer($attempt, $item->id, $item->correct_option_id);
    $attempt = $service->submit($attempt);

    $this->actingAs($this->world['instructor'], 'instructor');
    $this->get(route('instructor.exams.results', $exam))->assertSuccessful()->assertSee($this->world['student']->name);
    $this->get(route('instructor.exams.results', [$exam, 'view' => 'analysis']))->assertSuccessful();
    $this->get(route('instructor.attempts.show', $attempt))->assertSuccessful()->assertSee('إجابة الطالب');
    $this->get(route('instructor.exams.export', $exam))->assertSuccessful()->assertDownload();
    $this->get(route('instructor.courses.questions.template', $this->world['course']))->assertSuccessful()->assertDownload();
});

it('renders the admin platform pages', function () {
    $admin = grantWithDerivedPermissions(\App\Models\User::factory()->create(), ['instructors.view', 'instructors.create', 'instructors.edit', 'learning_platform.view', 'learning_platform.manage_exams']);
    $exam = Exam::factory()->create(['course_id' => $this->world['course']->id, 'year_id' => $this->world['year']->id, 'semester' => Semester::FIRST]);

    $this->actingAs($admin);
    foreach ([route('instructors.index'), route('instructors.create'), route('instructors.edit', $this->world['instructor']), route('instructors.assignments'), route('platform.materials'), route('platform.exams'), route('platform.exams.results', $exam)] as $url) {
        $this->get($url)->assertSuccessful();
    }
});

it('renders branded error pages', function () {
    $this->get('/student/this-page-does-not-exist')->assertNotFound()->assertSee('الصفحة غير موجودة');
});
