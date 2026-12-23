<?php

use App\Enums\Semester;
use App\Enums\SemesterStatus;
use App\Models\AcademicAdvisor;
use App\Models\CertificateType;
use App\Models\Course;
use App\Models\Department;
use App\Models\FailingGradeSetting;
use App\Models\Grade;
use App\Models\Level;
use App\Models\RegistrationFee;
use App\Models\Specialization;
use App\Models\Student;
use App\Models\StudentFeeTicket;
use App\Models\User;
use App\Models\Year;
use App\Services\WalletService;
use Spatie\Permission\Models\Permission;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(Tests\TestCase::class)
 // ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Grants permissions the way a deploy would: the named ones plus every newer,
 * finer-grained permission that `permissions:sync` derives from them.
 *
 * @param  array<int, string>|string  $permissions
 */
function grantWithDerivedPermissions(User $user, array|string $permissions): User
{
    app(\App\Services\PermissionSyncService::class)->sync();

    $user->givePermissionTo(\App\Support\PermissionCatalog::impliedBy((array) $permissions));

    return $user;
}

/**
 * Builds a student sitting in a specialization/level that charges 100 per hour
 * plus a flat 500 ministerial fee, with two 3-hour courses available.
 */
function billingWorld(): array
{
    foreach (['course_registrations.view', 'course_registrations.create', 'course_registrations.delete'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    $specialization = Specialization::create(['name' => 'علوم حاسب', 'code' => 'CS']);
    $certificateType = CertificateType::create(['name' => 'ثانوية عامة', 'total_score' => 410]);
    $department = Department::create(['name' => 'شعبة أ', 'specialization_id' => $specialization->id]);
    $level = Level::create(['name' => 'الفرقة الأولى']);

    Grade::create(['name' => 'Pending', 'is_pending_default' => true, 'order' => 0]);
    $failGrade = Grade::create(['name' => 'F', 'is_pending_default' => false, 'order' => 10]);
    FailingGradeSetting::create(['grade_id' => $failGrade->id]);

    $year = Year::create([
        'year' => '2025-2026',
        'first_semester_status' => SemesterStatus::OPEN_REGISTRATION,
        'second_semester_status' => SemesterStatus::DISABLED,
        'summer_semester_status' => SemesterStatus::DISABLED,
    ]);

    RegistrationFee::create([
        'specialization_id' => $specialization->id,
        'level_id' => $level->id,
        'hour_payment' => 100,
        'ministerial_payment' => 500,
        'total_student_payment' => 2000,
    ]);

    $courses = collect(['CS101', 'CS102'])->map(fn ($code, $i) => Course::create([
        'code' => $code,
        'name' => 'مادة '.$code,
        'hours' => 3,
        'is_selected' => false,
        'is_active' => true,
        'specialization_id' => $specialization->id,
        'level_id' => $level->id,
        'semester' => 'الأول',
    ]));

    $student = Student::create([
        'name' => 'طالب تجريبي',
        'certificate_type_id' => $certificateType->id,
        'national_id' => '29901010101011',
        'username' => 'CS250001',
        'password' => bcrypt('password'),
        'plain_password' => 'password',
        'department_id' => $department->id,
        'level_id' => $level->id,
        'year_id' => $year->id,
        'semester' => Semester::FIRST->value,
    ]);

    $admin = User::factory()->create();
    $admin->givePermissionTo(['course_registrations.view', 'course_registrations.create', 'course_registrations.delete']);

    $advisor = AcademicAdvisor::create([
        'name' => 'مرشد تجريبي',
        'username' => 'advisor1',
        'password' => bcrypt('password'),
        'max_students' => 50,
    ]);

    return compact('student', 'admin', 'advisor', 'year', 'courses', 'specialization', 'level', 'department');
}

/**
 * The chs grade scale (A+ … F, FX, IC, W) with points and score ranges.
 */
function seedResultScale(): void
{
    $scale = [
        ['A+', 4.00, 95, 100, true], ['A', 3.70, 90, 94, true], ['B+', 3.40, 85, 89, true], ['B', 3.00, 80, 84, true],
        ['C+', 2.70, 72, 79, true], ['C', 2.30, 65, 71, true], ['D+', 2.20, 55, 64, true], ['D', 2.00, 50, 54, true],
        ['F', 0.00, 0, 49, true], ['FX', 0.00, null, null, true], ['IC', null, null, null, false], ['W', null, null, null, false],
    ];

    foreach ($scale as $order => [$name, $points, $min, $max, $countsInGpa]) {
        Grade::updateOrCreate(['name' => $name], [
            'points' => $points, 'min_score' => $min, 'max_score' => $max,
            'counts_in_gpa' => $countsInGpa, 'order' => $order + 1, 'is_pending_default' => false,
        ]);
    }

    Grade::pendingDefault()->update(['counts_in_gpa' => false]);
}

/**
 * Another student in billingWorld()'s department, level and year.
 */
function seatCardStudent(array $world, string $name, string $username): Student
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
    ]);
}

function fundWallet(Student $student, float $amount, Year $year): void
{
    app(WalletService::class)->deposit(
        student: $student,
        amount: $amount,
        yearId: $year->id,
        semester: Semester::FIRST,
        reason: 'رصيد اختبار',
    );
}

function issueTicket(Student $student, Year $year, float $amount = 2000, string $status = 'pending'): StudentFeeTicket
{
    return StudentFeeTicket::create([
        'ticket_number' => 'T'.uniqid(),
        'student_id' => $student->id,
        'fee_type' => 'registration',
        'fee_id' => 1,
        'fee_name' => 'مصاريف تسجيل',
        'amount' => $amount,
        'status' => $status,
        'year_id' => $year->id,
        'semester' => Semester::FIRST->value,
    ]);
}

/**
 * billingWorld() plus a second specialization priced differently, to transfer into.
 */
function transferWorld(): array
{
    $world = billingWorld();

    $permissions = ['student_transfers.view', 'student_transfers.create', 'student_transfers.approve', 'student_transfers.reject'];

    foreach ($permissions as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    $targetSpecialization = Specialization::create(['name' => 'English', 'code' => 'E']);
    $targetDepartment = Department::create(['name' => 'شعبة إنجليزي', 'specialization_id' => $targetSpecialization->id]);

    RegistrationFee::create([
        'specialization_id' => $targetSpecialization->id,
        'level_id' => $world['level']->id,
        'hour_payment' => 250,
        'ministerial_payment' => 700,
        'total_student_payment' => 3000,
    ]);

    grantWithDerivedPermissions($world['admin'], $permissions);

    return $world + compact('targetSpecialization', 'targetDepartment', 'permissions');
}

/**
 * An approved registration for the student's current term, already charged to the wallet.
 */
function chargedRegistration(array $world, int $courseCount = 2): \App\Models\Registration
{
    $registration = \App\Models\Registration::create([
        'student_id' => $world['student']->id,
        'year_id' => $world['year']->id,
        'semester' => Semester::FIRST,
        'status' => \App\Enums\RegistrationStatus::APPROVED,
    ]);

    $pendingGrade = \App\Models\Grade::where('is_pending_default', true)->firstOrFail();

    foreach ($world['courses']->take($courseCount) as $course) {
        \App\Models\RegistrationCourse::create([
            'registration_id' => $registration->id,
            'course_id' => $course->id,
            'grade_id' => $pendingGrade->id,
        ]);
    }

    app(\App\Services\RegistrationBillingService::class)->settle($registration, $world['admin']);

    return $registration->refresh();
}

function makeRequest(array $world, ?string $reason = 'رغبة الطالب'): \App\Models\StudentTransferRequest
{
    return app(\App\Services\StudentTransferService::class)->create(
        student: $world['student'],
        toDepartmentId: $world['targetDepartment']->id,
        toLevelId: $world['level']->id,
        reason: $reason,
        actor: $world['admin'],
    );
}

/**
 * Lecture-scheduling world: specialization + level + first-semester course
 * linked to one شعبة, an active Year, a 300-seat auditorium, a
 * fully-permissioned admin, and N distributed section numbers (سكاشن)
 * holding one student each.
 *
 * @return array{specialization: \App\Models\Specialization, certificateType: \App\Models\CertificateType, level: \App\Models\Level, year: \App\Models\Year, course: \App\Models\Course, department: \App\Models\Department, sectionCount: int, venue: \App\Models\Venue, admin: \App\Models\User}
 */
function schedulingWorld(int $sectionCount = 12): array
{
    foreach (['venues.view', 'venues.create', 'venues.edit', 'venues.delete', 'lecture_schedules.view', 'lecture_schedules.create', 'lecture_schedules.edit', 'lecture_schedules.delete'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    $specialization = Specialization::create(['name' => 'محاسبة', 'code' => 'ACC-'.uniqid()]);
    $certificateType = CertificateType::firstOrCreate(['name' => 'ثانوية عامة'], ['total_score' => 410]);
    $level = Level::create(['name' => 'الفرقة الأولى']);

    $year = Year::create([
        'year' => '2025-2026',
        'first_semester_status' => SemesterStatus::OPEN_REGISTRATION,
        'second_semester_status' => SemesterStatus::DISABLED,
        'summer_semester_status' => SemesterStatus::DISABLED,
    ]);

    $course = Course::create([
        'code' => 'ACC-'.uniqid(),
        'name' => 'محاسبه',
        'hours' => 3,
        'is_selected' => false,
        'is_active' => true,
        'specialization_id' => $specialization->id,
        'level_id' => $level->id,
        'semester' => 'الأول',
    ]);

    $department = Department::create(['name' => 'شعبة المحاسبة', 'specialization_id' => $specialization->id]);
    $course->departments()->attach($department);

    $venue = \App\Models\Venue::factory()->create(['name' => 'مدرج أ', 'capacity' => 300]);

    $admin = User::factory()->create();
    $admin->givePermissionTo([
        'venues.view', 'venues.create', 'venues.edit', 'venues.delete',
        'lecture_schedules.view', 'lecture_schedules.create', 'lecture_schedules.edit', 'lecture_schedules.delete',
    ]);

    $world = compact('specialization', 'certificateType', 'level', 'year', 'course', 'department', 'sectionCount', 'venue', 'admin');

    for ($sectionNumber = 1; $sectionNumber <= $sectionCount; $sectionNumber++) {
        seedSectionStudents($sectionNumber, 1, $world);
    }

    return $world;
}

/**
 * Seed students of the scheduling world's specialization/level. A null section
 * number leaves them undistributed.
 */
function seedSectionStudents(?int $sectionNumber, int $count, array $world): void
{
    for ($i = 0; $i < $count; $i++) {
        Student::create([
            'name' => 'طالب تجريبي',
            'certificate_type_id' => $world['certificateType']->id,
            'national_id' => fake()->unique()->numerify('##############'),
            'username' => fake()->unique()->numerify('2#######'),
            'password' => bcrypt('password'),
            'plain_password' => 'password',
            'department_id' => $world['department']->id,
            'level_id' => $world['level']->id,
            'section_number' => $sectionNumber,
            'year_id' => $world['year']->id,
            'semester' => Semester::FIRST->value,
        ]);
    }
}

/**
 * Exam-scheduling world: a year with an open first semester, two courses in
 * one specialization/level, five students approved in BOTH courses (shared
 * audience for conflict tests), one pending student, and a venue.
 */
function examWorld(int $studentCount = 5): array
{
    foreach (['exam_schedules.view', 'exam_schedules.create', 'exam_schedules.edit', 'exam_schedules.delete', 'exam_schedules.publish'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    $specialization = Specialization::create(['name' => 'محاسبة', 'code' => 'EXM-'.uniqid()]);
    $level = Level::create(['name' => 'الفرقة الأولى']);
    $department = Department::create(['name' => '1', 'specialization_id' => $specialization->id]);

    $year = Year::create([
        'year' => '2025-2026',
        'first_semester_status' => SemesterStatus::OPEN_REGISTRATION,
        'second_semester_status' => SemesterStatus::DISABLED,
        'summer_semester_status' => SemesterStatus::DISABLED,
    ]);

    $courses = collect(['E1' => 'إحصاء', 'E2' => 'جبر'])->map(fn ($name, $code) => Course::create([
        'code' => $code.'-'.uniqid(),
        'name' => $name,
        'hours' => 3,
        'is_selected' => false,
        'is_active' => true,
        'specialization_id' => $specialization->id,
        'level_id' => $level->id,
        'semester' => 'الأول',
    ]));

    $students = collect(range(1, $studentCount))->map(fn ($i) => \App\Models\Student::create([
        'name' => 'طالب '.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
        'certificate_type_id' => CertificateType::firstOrCreate(['name' => 'ثانوية عامة'], ['total_score' => 410])->id,
        'national_id' => '29901010'.str_pad((string) $i, 6, '0', STR_PAD_LEFT),
        'username' => 'EXM'.str_pad((string) $i, 6, '0', STR_PAD_LEFT),
        'password' => bcrypt('password'),
        'plain_password' => 'password',
        'department_id' => $department->id,
        'level_id' => $level->id,
        'year_id' => $year->id,
        'semester' => Semester::FIRST->value,
    ]));

    $grade = Grade::firstOrCreate(['name' => 'Pending'], ['is_pending_default' => true, 'order' => 0]);

    foreach ($students as $student) {
        $registration = \App\Models\Registration::create([
            'student_id' => $student->id,
            'year_id' => $year->id,
            'semester' => Semester::FIRST,
            'status' => \App\Enums\RegistrationStatus::APPROVED,
        ]);

        foreach ($courses as $course) {
            $registration->courses()->create(['course_id' => $course->id, 'grade_id' => $grade->id]);
        }
    }

    $pendingStudent = \App\Models\Student::create([
        'name' => 'طالب قيد الانتظار',
        'certificate_type_id' => CertificateType::firstOrCreate(['name' => 'ثانوية عامة'], ['total_score' => 410])->id,
        'national_id' => '29901011999999',
        'username' => 'EXMPENDING',
        'password' => bcrypt('password'),
        'plain_password' => 'password',
        'department_id' => $department->id,
        'level_id' => $level->id,
        'year_id' => $year->id,
        'semester' => Semester::FIRST->value,
    ]);

    $pendingRegistration = \App\Models\Registration::create([
        'student_id' => $pendingStudent->id,
        'year_id' => $year->id,
        'semester' => Semester::FIRST,
        'status' => \App\Enums\RegistrationStatus::PENDING,
    ]);

    foreach ($courses as $course) {
        $pendingRegistration->courses()->create(['course_id' => $course->id, 'grade_id' => $grade->id]);
    }

    $venue = \App\Models\Venue::factory()->create(['name' => 'مدرج أ', 'capacity' => 300]);

    $admin = User::factory()->create();
    $admin->givePermissionTo([
        'exam_schedules.view', 'exam_schedules.create', 'exam_schedules.edit', 'exam_schedules.delete', 'exam_schedules.publish',
    ]);

    return compact('specialization', 'level', 'department', 'year', 'courses', 'students', 'pendingStudent', 'venue', 'admin');
}

function examService(): \App\Services\ExamScheduleService
{
    return app(\App\Services\ExamScheduleService::class);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function examCommittee(array $world, array $overrides = []): \App\Models\ExamCommittee
{
    return examService()->createCommittee(array_merge([
        'year_id' => $world['year']->id,
        'semester' => Semester::FIRST->value,
        'venue_id' => $world['venue']->id,
        'name' => 'لجنة 1',
        'capacity' => 10,
    ], $overrides));
}

/**
 * A committee already holding every approved world student.
 *
 * @param  array<string, mixed>  $overrides
 */
function filledExamCommittee(array $world, array $overrides = []): \App\Models\ExamCommittee
{
    $committee = examCommittee($world, $overrides);
    examService()->addStudentsByCodes($committee, $world['students']->pluck('username')->all());

    return $committee->fresh();
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function examSessionAttributes(array $world, array $overrides = []): array
{
    return array_merge([
        'course_id' => $world['courses']['E1']->id,
        'type' => \App\Enums\ExamType::REGULAR->value,
        'exam_date' => '2026-01-15',
        'start_time' => '09:00',
        'end_time' => '11:00',
    ], $overrides);
}

/**
 * Learning-platform world on top of billingWorld(): an instructor assigned to
 * the first course in the current term, and the student approved in it.
 *
 * @return array<string, mixed>
 */
function platformWorld(): array
{
    $world = billingWorld();
    $course = $world['courses']->first();

    $instructor = \App\Models\Instructor::factory()->create(['username' => 'dr.test']);

    \App\Models\CourseInstructor::create([
        'course_id' => $course->id,
        'instructor_id' => $instructor->id,
        'year_id' => $world['year']->id,
        'semester' => Semester::FIRST,
    ]);

    $registration = platformRegister($world['student'], $world['year'], [$course]);

    return $world + ['instructor' => $instructor, 'course' => $course, 'registration' => $registration];
}

/**
 * Register a student in courses for the year's first semester (approved by default).
 *
 * @param  iterable<int, Course>  $courses
 */
function platformRegister(Student $student, Year $year, iterable $courses, \App\Enums\RegistrationStatus $status = \App\Enums\RegistrationStatus::APPROVED, Semester $semester = Semester::FIRST): \App\Models\Registration
{
    $registration = \App\Models\Registration::create([
        'student_id' => $student->id,
        'year_id' => $year->id,
        'semester' => $semester,
        'status' => $status,
    ]);

    $grade = Grade::where('is_pending_default', true)->first() ?? Grade::create(['name' => 'Pending', 'is_pending_default' => true, 'order' => 0]);

    foreach ($courses as $course) {
        $registration->courses()->create(['course_id' => $course->id, 'grade_id' => $grade->id]);
    }

    return $registration;
}

/**
 * Fill the course's bank with active single-choice questions (first option correct).
 */
function seedQuestionBank(Course $course, int $count = 10, ?string $topic = null): void
{
    \App\Models\Question::factory()->count($count)->withOptions()->create(['course_id' => $course->id, 'topic' => $topic]);
}

/**
 * A 2-page-ish minimal valid PDF on the private disk, returned as a material.
 *
 * @param  array<string, mixed>  $attributes
 */
function platformMaterial(array $world, array $attributes = []): \App\Models\CourseMaterial
{
    $path = 'course-materials/'.$world['course']->id.'/'.\Illuminate\Support\Str::uuid().'.pdf';
    \Illuminate\Support\Facades\Storage::disk('local')->put($path, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");

    return \App\Models\CourseMaterial::factory()->create([
        'course_id' => $world['course']->id,
        'year_id' => $world['year']->id,
        'semester' => Semester::FIRST,
        'instructor_id' => $world['instructor']->id,
        'file_path' => $path,
        ...$attributes,
    ]);
}
