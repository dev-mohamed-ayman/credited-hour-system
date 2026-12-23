<?php

use App\Enums\RegistrationStatus;
use App\Enums\Semester;
use App\Enums\Student\EnlistmentStatus;
use App\Livewire\Admin\Reports\CourseEnrollmentReport;
use App\Livewire\Admin\Reports\DailyCollectionsReport;
use App\Livewire\Admin\Reports\EnlistmentReport;
use App\Livewire\Admin\Reports\GradeDistributionReport;
use App\Livewire\Admin\Reports\GradeSheets;
use App\Livewire\Admin\Reports\PendingResultsReport;
use App\Livewire\Admin\Reports\RegisteredCoursesReport;
use App\Livewire\Admin\Reports\SeatNumbersReport;
use App\Livewire\Admin\Reports\StudyRecordReport;
use App\Livewire\Admin\Reports\TopStudentsReport;
use App\Livewire\Admin\Reports\UnregisteredStudentsReport;
use App\Livewire\Admin\Reports\VenueStatsReport;
use App\Livewire\Admin\Reports\WarningsReport;
use App\Models\Course;
use App\Models\ExamCommittee;
use App\Models\ExamCommitteeStudent;
use App\Models\ExamSession;
use App\Models\Grade;
use App\Models\LectureSchedule;
use App\Models\Level;
use App\Models\Registration;
use App\Models\RegistrationCourse;
use App\Models\Student;
use App\Models\StudentEnlistment;
use App\Models\StudentFeeTicket;
use App\Models\StudentWarning;
use App\Models\User;
use App\Models\Venue;
use App\Services\GpaCalculator;
use Database\Seeders\PermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionsSeeder::class);
    $this->world = billingWorld();
    seedResultScale();

    $this->otherLevel = Level::create(['name' => 'الفرقة الثانية']);
    $this->backlogCourse = Course::create([
        'code' => 'CS201', 'name' => 'مادة متقدمة', 'hours' => 2, 'is_selected' => false, 'is_active' => true,
        'specialization_id' => $this->world['specialization']->id, 'level_id' => $this->otherLevel->id, 'semester' => 'الأول',
    ]);

    $this->ali = rptStudent($this->world, 'RP0001', 'علي', ['seat_number' => '30', 'gender' => 'male']);
    $this->mona = rptStudent($this->world, 'RP0002', 'منى', ['seat_number' => '10', 'gender' => 'female']);
    $this->omar = rptStudent($this->world, 'RP0003', 'عمر', ['gender' => 'male', 'is_foreign' => true]);

    [$cs101, $cs102] = $this->world['courses']->all();

    rptRegistration($this->world, $this->ali, RegistrationStatus::APPROVED, [$cs101->id => 'A', $this->backlogCourse->id => 'B']);
    rptRegistration($this->world, $this->mona, RegistrationStatus::PENDING, [$cs101->id => 'F', $cs102->id => 'Pending']);
});

function rptStudent(array $world, string $username, string $name, array $attributes = []): Student
{
    return Student::create([
        'name' => $name,
        'certificate_type_id' => $world['student']->certificate_type_id,
        'national_id' => fake()->unique()->numerify('##############'),
        'username' => $username,
        'password' => bcrypt('password'),
        'plain_password' => 'password',
        'department_id' => $world['department']->id,
        'level_id' => $world['level']->id,
        'year_id' => $world['year']->id,
        'semester' => Semester::FIRST->value,
        'status' => 'registered',
        'study_status' => 'freshman',
        'birth_date' => '2005-03-15',
        ...$attributes,
    ]);
}

/**
 * @param  array<int, string>  $gradesByCourseId
 */
function rptRegistration(array $world, Student $student, RegistrationStatus $status, array $gradesByCourseId): Registration
{
    $registration = Registration::create([
        'student_id' => $student->id, 'year_id' => $world['year']->id, 'semester' => Semester::FIRST->value, 'status' => $status,
    ]);

    foreach ($gradesByCourseId as $courseId => $gradeName) {
        RegistrationCourse::create([
            'registration_id' => $registration->id,
            'course_id' => $courseId,
            'grade_id' => Grade::where('name', $gradeName)->value('id'),
            'total_score' => $gradeName === 'Pending' ? null : 70,
        ]);
    }

    return $registration;
}

function rptUser(array $permissions): User
{
    $user = User::factory()->create();
    $user->givePermissionTo($permissions);

    return $user;
}

function rptRows(string $component, array $permissions, array $properties = []): array
{
    $screen = Livewire::actingAs(rptUser($permissions))->test($component);

    foreach ($properties as $property => $value) {
        $screen->set($property, $value);
    }

    return $screen->instance()->rows();
}

dataset('report pages', [
    'enlistment' => ['reports.enlistment', 'reports.enlistment'],
    'study record' => ['reports.study-record', 'reports.study_record'],
    'registered courses' => ['reports.registered-courses', 'reports.registered_courses'],
    'unregistered' => ['reports.unregistered', 'reports.unregistered'],
    'seat numbers' => ['reports.seat-numbers', 'reports.seat_numbers'],
    'warnings' => ['reports.warnings', 'reports.warnings'],
    'grade sheets' => ['reports.grade-sheets', 'reports.grade_sheets'],
    'grade distribution' => ['reports.grade-distribution', 'reports.grade_distribution'],
    'top students' => ['reports.top-students', 'reports.top_students'],
    'pending results' => ['reports.pending-results', 'reports.pending_results'],
    'course enrollment' => ['reports.course-enrollment', 'reports.course_enrollment'],
    'daily collections' => ['reports.daily-collections', 'reports.daily_collections'],
    'venue stats' => ['reports.venue-stats', 'reports.venue_stats'],
]);

it('opens each report only with its own permission', function (string $route, string $permission) {
    $this->actingAs(rptUser([$permission === 'reports.top_students' ? 'reports.warnings' : 'reports.top_students']))
        ->get(route($route))
        ->assertForbidden();

    $this->actingAs(rptUser([$permission]))
        ->get(route($route))
        ->assertSuccessful();
})->with('report pages');

it('lists only the permitted reports in the hub and hides it from others', function () {
    $this->actingAs(rptUser(['dashboard.view']))->get(route('reports.index'))->assertForbidden();

    $this->actingAs(rptUser(['reports.enlistment', 'finance.view']))
        ->get(route('reports.index'))
        ->assertSuccessful()
        ->assertSee('سجل التجنيد')
        ->assertSee('السجل المالي للطلاب')
        ->assertDontSee('كشوف الدرجات')
        ->assertDontSee('إحصائيات الترم');
});

it('shows the hub reports as one tab per permitted group with a search box', function () {
    $this->actingAs(rptUser(['reports.enlistment', 'finance.view']))
        ->get(route('reports.index'))
        ->assertSuccessful()
        ->assertSee('role="tab"', false)
        ->assertSee('ابحث عن تقرير')
        ->assertSeeInOrder(['شئون الطلاب', 'المالية'])
        ->assertDontSee('الكنترول والنتائج');
});

it('lists male egyptian students in the enlistment register with their military data', function () {
    StudentEnlistment::factory()->temporaryExemption()->create([
        'student_id' => $this->ali->id,
        'military_number_year' => '2005',
        'military_number_center' => '123',
        'military_number_serial' => '45678',
    ]);

    $rows = collect(rptRows(EnlistmentReport::class, ['reports.enlistment']));

    expect($rows->pluck('username')->all())->toBe(['RP0001'])
        ->and($rows->first()['n_military_center'])->toBe('123')
        ->and($rows->first()['status'])->toBe('إعفاء مؤقت')
        ->and($rows->first()['n_birth_year'])->toBe(2005)
        ->and($rows->first()['age_28_date'])->toBe('2033-03-15');

    expect(rptRows(EnlistmentReport::class, ['reports.enlistment'], ['enlistmentStatus' => EnlistmentStatus::DEFERMENT->value]))->toBe([]);
});

it('edits enlistment data only with the edit permission', function () {
    Livewire::actingAs(rptUser(['reports.enlistment']))
        ->test(EnlistmentReport::class)
        ->call('editRow', $this->ali->id)
        ->assertForbidden();

    Livewire::actingAs(rptUser(['reports.enlistment', 'reports.enlistment_edit']))
        ->test(EnlistmentReport::class)
        ->call('editRow', $this->ali->id)
        ->assertSet('form.military_number_year', '2005')
        ->set('form.status', EnlistmentStatus::DEFERMENT->value)
        ->set('form.recruitment_area', 'منطقة الإسكندرية')
        ->set('form.military_number_year', '20')
        ->call('saveEnlistment')
        ->assertHasErrors(['form.military_number_year'])
        ->set('form.military_number_year', '2005')
        ->call('saveEnlistment')
        ->assertHasNoErrors()
        ->assertSet('editingStudentId', null);

    expect($this->ali->enlistment()->first())
        ->status->toBe(EnlistmentStatus::DEFERMENT)
        ->recruitment_area->toBe('منطقة الإسكندرية');
});

it('builds the study record with cumulative gpa per student', function () {
    $rows = collect(rptRows(StudyRecordReport::class, ['reports.study_record']))->keyBy('username');

    expect($rows)->toHaveCount(4)
        ->and($rows['RP0001']['gender'])->toBe('ذكر')
        ->and($rows['RP0001']['study_status'])->toBe('مستجد')
        ->and($rows['RP0001']['n_cgpa'])->toBe(number_format(app(GpaCalculator::class)->cumulative($this->ali)['gpa'], 2, '.', ''))
        ->and($rows['RP0001']['n_total_hours'])->toBe(5);
});

it('ticks the level courses and lists backlog courses in the course matrix', function () {
    $committee = ExamCommittee::factory()->create(['year_id' => $this->world['year']->id, 'semester' => Semester::FIRST]);
    ExamCommitteeStudent::create(['exam_committee_id' => $committee->id, 'student_id' => $this->ali->id, 'seat_number' => 30]);
    ExamCommitteeStudent::create(['exam_committee_id' => $committee->id, 'student_id' => $this->mona->id, 'seat_number' => 10]);

    [$cs101, $cs102] = $this->world['courses']->all();

    $paidOnly = Livewire::actingAs(rptUser(['reports.registered_courses']))
        ->test(RegisteredCoursesReport::class)
        ->set('levelId', $this->world['level']->id);

    $rows = $paidOnly->instance()->rows();

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['username'])->toBe('RP0001')
        ->and($rows[0]['c_'.$cs101->id])->toBe('✓')
        ->and($rows[0]['other_courses'])->toBe('مادة متقدمة (CS201)')
        ->and($rows[0]['n_hours'])->toBe(5)
        ->and($paidOnly->instance()->title())->toBe('كشف الطلاب المسددين بالمواد');

    $all = collect($paidOnly->set('mode', RegisteredCoursesReport::MODE_ALL)->instance()->rows())->keyBy('username');

    expect($all)->toHaveCount(2)
        ->and($all['RP0002']['c_'.$cs102->id])->toBe('✓')
        ->and($all['RP0002']['c_'.$cs101->id])->toBe('✓')
        ->and(collect($all)->first()['username'])->toBe('RP0002');
});

it('asks for the required filters before running the course matrix', function () {
    Livewire::actingAs(rptUser(['reports.registered_courses']))
        ->test(RegisteredCoursesReport::class)
        ->assertSee('اختر الفرقة لعرض التقرير');
});

it('lists the students without a registration this term', function () {
    $enrolled = rptRows(UnregisteredStudentsReport::class, ['reports.unregistered']);
    $everyone = rptRows(UnregisteredStudentsReport::class, ['reports.unregistered'], ['studentStatus' => '']);

    expect(collect($enrolled)->pluck('username')->all())->toBe(['RP0003'])
        ->and(collect($everyone)->pluck('username')->sort()->values()->all())->toBe(['CS250001', 'RP0003']);
});

it('orders the seat number sheet of the chosen term by seat number with missing ones last', function () {
    $first = ExamCommittee::factory()->create(['name' => 'لجنة الأول', 'year_id' => $this->world['year']->id, 'semester' => Semester::FIRST]);
    $second = ExamCommittee::factory()->create(['name' => 'لجنة الثاني', 'year_id' => $this->world['year']->id, 'semester' => Semester::SECOND]);
    ExamCommitteeStudent::create(['exam_committee_id' => $first->id, 'student_id' => $this->ali->id, 'seat_number' => 30]);
    ExamCommitteeStudent::create(['exam_committee_id' => $first->id, 'student_id' => $this->mona->id, 'seat_number' => 10]);
    ExamCommitteeStudent::create(['exam_committee_id' => $second->id, 'student_id' => $this->ali->id, 'seat_number' => 5]);

    $firstTerm = rptRows(SeatNumbersReport::class, ['reports.seat_numbers'], ['yearId' => $this->world['year']->id, 'semester' => Semester::FIRST->value]);
    $secondTerm = rptRows(SeatNumbersReport::class, ['reports.seat_numbers'], ['yearId' => $this->world['year']->id, 'semester' => Semester::SECOND->value]);

    expect(collect($firstTerm)->pluck('username')->take(2)->all())->toBe(['RP0002', 'RP0001'])
        ->and(collect($firstTerm)->firstWhere('username', 'RP0001')['committee'])->toBe('لجنة الأول')
        ->and(collect($secondTerm)->first()['username'])->toBe('RP0001')
        ->and(collect($secondTerm)->first()['n_seat_number'])->toBe(5)
        ->and(collect($secondTerm)->firstWhere('username', 'RP0002')['n_seat_number'])->toBeNull();
});

it('counts the current warnings of each student', function () {
    StudentWarning::create(['student_id' => $this->ali->id, 'type' => 'warning', 'reason' => 'غياب', 'is_active' => true]);
    StudentWarning::create(['student_id' => $this->ali->id, 'type' => 'danger', 'reason' => 'رسوب', 'is_active' => true]);
    StudentWarning::create(['student_id' => $this->mona->id, 'type' => 'warning', 'reason' => 'قديم', 'is_active' => false]);

    $rows = rptRows(WarningsReport::class, ['reports.warnings']);

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['n_current_warnings'])->toBe(2);

    expect(rptRows(WarningsReport::class, ['reports.warnings'], ['activeOnly' => '']))->toHaveCount(2);
});

it('reports grade distribution, pending results and enrollment per course', function () {
    [$cs101] = $this->world['courses']->all();
    $aGrade = Grade::where('name', 'A')->value('id');
    $fGrade = Grade::where('name', 'F')->value('id');

    $distribution = collect(rptRows(GradeDistributionReport::class, ['reports.grade_distribution']))->keyBy('code');

    expect($distribution['CS101']['n_registered'])->toBe(2)
        ->and($distribution['CS101']['n_grade_'.$aGrade])->toBe(1)
        ->and($distribution['CS101']['n_grade_'.$fGrade])->toBe(1)
        ->and($distribution['CS101']['n_pass_rate'])->toBe('50.0');

    $pending = rptRows(PendingResultsReport::class, ['reports.pending_results']);

    expect($pending)->toHaveCount(1)
        ->and($pending[0]['code'])->toBe('CS102')
        ->and($pending[0]['n_pending'])->toBe(1);

    $enrollment = collect(rptRows(CourseEnrollmentReport::class, ['reports.course_enrollment']))->keyBy('code');

    expect($enrollment['CS101'])
        ->n_approved->toBe(1)
        ->n_pending->toBe(1)
        ->n_total_hours->toBe(6);
});

it('ranks students by cumulative gpa', function () {
    $rows = rptRows(TopStudentsReport::class, ['reports.top_students']);

    expect(collect($rows)->pluck('username')->all())->toBe(['RP0001', 'RP0002'])
        ->and($rows[0]['n_rank'])->toBe(1);
});

it('analyses collections per day by fee type', function () {
    foreach ([['registration', 1000, 'cash', '-2 days'], ['additional', 200, 'credit', '-2 days'], ['registration', 500, 'cash', 'now']] as [$type, $amount, $method, $when]) {
        StudentFeeTicket::create([
            'ticket_number' => 'RPT'.uniqid().mt_rand(100, 999), 'student_id' => $this->ali->id, 'fee_type' => $type, 'fee_id' => 1,
            'amount' => $amount, 'status' => 'paid', 'payment_method' => $method, 'paid_at' => now()->modify($when),
            'year_id' => $this->world['year']->id, 'semester' => Semester::FIRST->value,
        ]);
    }

    $rows = rptRows(DailyCollectionsReport::class, ['reports.daily_collections'], [
        'fromDate' => now()->subWeek()->toDateString(),
        'toDate' => now()->toDateString(),
    ]);

    expect($rows)->toHaveCount(2)
        ->and($rows[0]['n_registration'])->toBe('1000.00')
        ->and($rows[0]['n_additional'])->toBe('200.00')
        ->and($rows[0]['n_credit'])->toBe('200.00')
        ->and($rows[0]['n_total'])->toBe('1200.00')
        ->and($rows[1]['n_total'])->toBe('500.00');
});

it('requires the export permission to download a report', function () {
    Livewire::actingAs(rptUser(['reports.seat_numbers']))
        ->test(SeatNumbersReport::class)
        ->assertDontSee('تصدير Excel')
        ->call('exportCsv')
        ->assertForbidden();

    Livewire::actingAs(rptUser(['reports.seat_numbers', 'reports.export']))
        ->test(SeatNumbersReport::class)
        ->call('exportCsv')
        ->assertFileDownloaded();
});

it('prints a grade sheet per student with term and cumulative gpa', function () {
    Livewire::actingAs(rptUser(['reports.grade_sheets']))
        ->test(GradeSheets::class)
        ->assertSee('اختر الفرقة لعرض كشوف الدرجات')
        ->set('levelId', $this->world['level']->id)
        ->assertSee('علي')
        ->assertSee('منى')
        ->assertSee('CS201')
        ->assertSee('المعدل الفصلي')
        ->set('search', 'RP0002')
        ->assertDontSee('RP0001');
});

it('limits the cumulative gpa to terms up to the given one', function () {
    $nextYear = \App\Models\Year::create([
        'year' => '2026-2027',
        'first_semester_status' => \App\Enums\SemesterStatus::DISABLED,
        'second_semester_status' => \App\Enums\SemesterStatus::DISABLED,
        'summer_semester_status' => \App\Enums\SemesterStatus::DISABLED,
    ]);
    Registration::create(['student_id' => $this->ali->id, 'year_id' => $nextYear->id, 'semester' => Semester::FIRST->value, 'status' => RegistrationStatus::APPROVED])
        ->courses()->create(['course_id' => $this->world['courses'][1]->id, 'grade_id' => Grade::where('name', 'F')->value('id')]);

    $calculator = app(GpaCalculator::class);

    expect($calculator->cumulative($this->ali->fresh(), $this->world['year'], Semester::SUMMER)['total_hours'])->toBe(5)
        ->and($calculator->cumulative($this->ali->fresh())['total_hours'])->toBe(8);
});

it('reports lecture and exam committee usage per venue for the term', function () {
    [$cs101, $cs102] = $this->world['courses']->all();
    $hall = Venue::factory()->create(['name' => 'مدرج أ', 'capacity' => 2]);
    $idle = Venue::factory()->create(['name' => 'معمل ب', 'capacity' => 40]);

    LectureSchedule::factory()->create(['venue_id' => $hall->id, 'course_id' => $cs101->id, 'year_id' => $this->world['year']->id, 'day' => 'saturday', 'start_time' => '09:00', 'end_time' => '10:30']);
    LectureSchedule::factory()->create(['venue_id' => $hall->id, 'course_id' => $cs102->id, 'year_id' => null, 'day' => 'sunday', 'start_time' => '11:00', 'end_time' => '12:30']);

    $committee = ExamCommittee::factory()->create(['venue_id' => $hall->id, 'year_id' => $this->world['year']->id, 'semester' => Semester::FIRST]);
    foreach ([$this->ali, $this->mona, $this->omar] as $seat => $student) {
        ExamCommitteeStudent::create(['exam_committee_id' => $committee->id, 'student_id' => $student->id, 'seat_number' => $seat + 1]);
    }
    ExamSession::factory()->create(['exam_committee_id' => $committee->id, 'course_id' => $cs101->id, 'exam_date' => '2026-01-15']);
    ExamSession::factory()->create(['exam_committee_id' => $committee->id, 'course_id' => $cs102->id, 'exam_date' => '2026-01-17']);
    ExamCommittee::factory()->create(['venue_id' => $idle->id, 'year_id' => $this->world['year']->id, 'semester' => Semester::SECOND]);

    $filters = ['yearId' => $this->world['year']->id, 'semester' => Semester::FIRST->value];
    $rows = collect(rptRows(VenueStatsReport::class, ['reports.venue_stats'], $filters))->keyBy('name');

    expect($rows['مدرج أ'])->toMatchArray([
        'n_lectures' => 2,
        'n_lecture_hours' => '3.0',
        'n_lecture_days' => 2,
        'n_courses' => 2,
        'n_committees' => 1,
        'n_committee_students' => 3,
        'n_peak_students' => 3,
        'n_fill_rate' => '150.0',
        'n_exam_sessions' => 2,
        'n_exam_days' => 2,
    ])
        ->and($rows['مدرج أ']['over_capacity'])->toContain('1 لجنة')
        ->and($rows['معمل ب'])->toMatchArray(['n_lectures' => 0, 'n_committees' => 0, 'over_capacity' => '']);

    expect(collect(rptRows(VenueStatsReport::class, ['reports.venue_stats'], $filters + ['usage' => 'unused']))->pluck('name')->all())->toBe(['معمل ب'])
        ->and(collect(rptRows(VenueStatsReport::class, ['reports.venue_stats'], $filters + ['usage' => 'over']))->pluck('name')->all())->toBe(['مدرج أ']);
});
