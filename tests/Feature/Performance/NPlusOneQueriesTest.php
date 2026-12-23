<?php

use App\Enums\RegistrationStatus;
use App\Enums\Semester;
use App\Livewire\Instructor\Home;
use App\Models\Student;
use App\Models\StudentDiscount;
use App\Models\Survey;
use App\Services\Platform\CourseAccessService;
use App\Services\Platform\SurveyService;
use App\Support\AcademicTerm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->world = platformWorld();
    $this->term = new AcademicTerm($this->world['year']->id, Semester::FIRST);

    [$first, $second] = [$this->world['courses'][0], $this->world['courses'][1]];

    $others = Student::factory()->count(3)->create(['department_id' => $this->world['student']->department_id, 'level_id' => $this->world['student']->level_id]);
    platformRegister($others[0], $this->world['year'], [$first, $second]);
    platformRegister($others[1], $this->world['year'], [$second]);
    platformRegister($others[2], $this->world['year'], [$first], RegistrationStatus::PENDING);
    $others[1]->delete();
});

it('fails the tests on any relation loaded inside a loop of models', function () {
    expect(Model::preventsLazyLoading())->toBeTrue();
});

it('counts the students of many courses in one query, like counting each course alone', function () {
    $access = app(CourseAccessService::class);
    $courseIds = $this->world['courses']->pluck('id');

    DB::enableQueryLog();
    $counts = $access->courseStudentCounts($courseIds, $this->term);
    expect(DB::getQueryLog())->toHaveCount(1);

    foreach ($courseIds as $courseId) {
        expect($counts[$courseId])->toBe($access->courseStudents($courseId, $this->term)->count());
    }

    expect($counts[$this->world['courses'][0]->id])->toBe(2)
        ->and($counts[$this->world['courses'][1]->id])->toBe(1);
});

it('gives the same expected survey answers for a list of surveys as one by one', function () {
    $surveys = collect([
        [$this->world['courses'][0]->id, $this->world['courses'][1]->id],
        [$this->world['courses'][1]->id],
    ])->map(function (array $courseIds, int $index) {
        $survey = Survey::query()->create([
            'title' => 'استبيان '.$index,
            'year_id' => $this->world['year']->id,
            'semester' => 'first',
            'created_by_user_id' => $this->world['admin']->id,
        ]);
        $survey->courses()->sync($courseIds);

        return $survey;
    });

    $service = app(SurveyService::class);
    $expected = $service->expectedResponsesForMany(Survey::query()->whereKey($surveys->pluck('id'))->get());

    foreach ($surveys as $survey) {
        expect($expected[$survey->id])->toBe($service->expectedResponses($survey->fresh()));
    }

    expect($expected[$surveys[0]->id])->toBe(3)
        ->and($service->expectedResponsesPerCourse($surveys[0]->fresh()))->toBe([
            $this->world['courses'][0]->id => 2,
            $this->world['courses'][1]->id => 1,
        ]);
});

it('shows the instructor the right numbers of each course', function () {
    Livewire::actingAs($this->world['instructor'], 'instructor')
        ->test(Home::class)
        ->assertViewHas('stats', fn ($stats) => $stats[$this->world['course']->id]['students'] === 2
            && $stats[$this->world['course']->id]['exams'] === 0);
});

it('knows a discount is not editable once used, from the loaded flag', function () {
    $discount = new StudentDiscount(['status' => 'active']);
    $discount->setRawAttributes(['status' => 'active', 'usages_exists' => true]);

    expect($discount->isEditable())->toBeFalse();

    $discount->setRawAttributes(['status' => 'active', 'usages_exists' => false]);

    expect($discount->isEditable())->toBeTrue();
});
