<?php

namespace Database\Seeders;

use App\Enums\DayOfWeek;
use App\Enums\ExamType;
use App\Enums\RegistrationStatus;
use App\Enums\Semester;
use App\Enums\SemesterStatus;
use App\Enums\Student\ApplicationCategory;
use App\Enums\Student\StudentStatus;
use App\Enums\Student\StudentWarningType;
use App\Enums\Student\StudyStatus;
use App\Enums\VenueType;
use App\Models\AcademicAdvisor;
use App\Models\CertificateType;
use App\Models\City;
use App\Models\Country;
use App\Models\Course;
use App\Models\CourseRegistrationSetting;
use App\Models\Department;
use App\Models\ExamCommittee;
use App\Models\FailingGradeSetting;
use App\Models\Grade;
use App\Models\LectureSchedule;
use App\Models\Level;
use App\Models\Nationality;
use App\Models\Registration;
use App\Models\RegistrationCourse;
use App\Models\RegistrationFee;
use App\Models\Specialization;
use App\Models\Student;
use App\Models\StudentFeeTicket;
use App\Models\StudentWarning;
use App\Models\Venue;
use App\Models\Year;
use App\Services\ExamScheduleService;
use App\Services\RegistrationBillingService;
use App\Services\StudentSectionDistributionService;
use App\Services\WalletService;
use App\Support\CourseSemesterMapper;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Fills the app with a walk-through of the registration and billing flow: one student
 * for each state the flow can be in, so every branch can be clicked through by hand.
 *
 * Safe to re-run — every record is keyed on a natural identifier.
 *
 * php artisan db:seed --class=DemoDataSeeder
 */
class DemoDataSeeder extends Seeder
{
    private const PASSWORD = 'Demo@1234';

    private const HOUR_PAYMENT = 150.0;

    private const MINISTERIAL_PAYMENT = 400.0;

    public function run(): void
    {
        $refs = $this->seedReferenceData();
        $year = $this->seedYear();
        $this->seedFees($refs);
        $courses = $this->seedCourses($refs);
        $advisor = $this->seedAdvisor();

        $this->seedStudents($refs, $year, $courses, $advisor);
        $this->seedDiscounts($year);
        $this->seedScheduling($refs, $year, $courses);
        $this->seedExams($refs, $year, $courses);

        $this->command?->newLine();
        $this->command?->info('تم إنشاء بيانات التجربة.');
        $this->command?->table(
            ['الكود الجامعي', 'الحالة', 'ماذا تختبر'],
            [
                ['CS250001', 'رصيد كافٍ، لا مديونية', 'تسجيل مواد ناجح من بوابة الطالب'],
                ['CS250002', 'عليه حافظتان غير مدفوعتين', 'بوابة المصاريف تمنع التسجيل'],
                ['CS250003', 'تسجيل معلّق ينتظر الموافقة', 'موافقة المرشد/الأدمن ثم الخصم'],
                ['CS250004', 'تسجيل معتمد ومخصوم', 'إضافة/حذف مادة ورؤية خصم الفرق'],
                ['CS250005', 'رصيد لا يكفي', 'رفض التسجيل لعدم كفاية الرصيد'],
                ['CS250006', 'إنذاران أكاديميان وسجل سابق', 'الإنذارات وCGPA في لوحة الطالب'],
                ['CS250002', 'خصم 500 ج.م نشط على حافظتيه المعلنتين', 'زر «تطبيق على الحافظة القائمة» وإعادة التسعير'],
                ['CS250006', 'خصم نسبة 25٪ على رسوم التسجيل', 'إصدار حافظة من Fee Issuance وشارة «خصم متاح»'],
            ]
        );
        $this->command?->newLine();
        $this->command?->info('كلمة المرور لكل الطلاب والمرشد: '.self::PASSWORD);
        $this->command?->info('المرشد الأكاديمي: advisor1');
    }

    /**
     * @return array<string, mixed>
     */
    private function seedReferenceData(): array
    {
        $country = Country::firstOrCreate(['name' => 'مصر']);
        City::firstOrCreate(['name' => 'القاهرة', 'country_id' => $country->id]);
        Nationality::firstOrCreate(['name' => 'مصري']);

        $certificateType = CertificateType::firstOrCreate(
            ['name' => 'الثانوية العامة - علمي رياضة'],
            ['total_score' => 410]
        );

        $specialization = Specialization::firstOrCreate(
            ['code' => 'CS'],
            ['name' => 'علوم الحاسب', 'course_code' => 'CS']
        );

        $department = Department::firstOrCreate(
            ['name' => 'شعبة نظم المعلومات', 'specialization_id' => $specialization->id]
        );

        $levels = $this->resolveLevels();

        $this->seedGrades();

        foreach ($levels as $level) {
            foreach ([Semester::FIRST, Semester::SECOND] as $semester) {
                CourseRegistrationSetting::firstOrCreate(
                    ['level_id' => $level->id, 'term_type' => $semester->value],
                    ['max_optional_courses' => 2]
                );
            }
        }

        return compact('certificateType', 'specialization', 'department', 'levels');
    }

    /**
     * Reuse the levels the app already has rather than adding near-duplicates that
     * differ only in spelling. Only a database with no levels gets a fresh set.
     *
     * @return \Illuminate\Support\Collection<int, Level>
     */
    private function resolveLevels(): \Illuminate\Support\Collection
    {
        $existing = Level::query()->orderBy('id')->get();

        if ($existing->count() >= 4) {
            return $existing->take(4)->values()->mapWithKeys(fn (Level $level, int $i) => [$i + 1 => $level]);
        }

        return collect(['الفرقة الأولى', 'الفرقة الثانية', 'الفرقة الثالثة', 'الفرقة الرابعة'])
            ->mapWithKeys(fn (string $name, int $i) => [$i + 1 => Level::firstOrCreate(['name' => $name])]);
    }

    private function seedGrades(): void
    {
        $grades = [
            ['name' => 'A+', 'points' => 4.00, 'min_score' => 95, 'max_score' => 100, 'counts_in_gpa' => true],
            ['name' => 'A', 'points' => 3.70, 'min_score' => 90, 'max_score' => 94, 'counts_in_gpa' => true],
            ['name' => 'B+', 'points' => 3.40, 'min_score' => 85, 'max_score' => 89, 'counts_in_gpa' => true],
            ['name' => 'B', 'points' => 3.00, 'min_score' => 80, 'max_score' => 84, 'counts_in_gpa' => true],
            ['name' => 'C+', 'points' => 2.70, 'min_score' => 72, 'max_score' => 79, 'counts_in_gpa' => true],
            ['name' => 'C', 'points' => 2.30, 'min_score' => 65, 'max_score' => 71, 'counts_in_gpa' => true],
            ['name' => 'D+', 'points' => 2.20, 'min_score' => 55, 'max_score' => 64, 'counts_in_gpa' => true],
            ['name' => 'D', 'points' => 2.00, 'min_score' => 50, 'max_score' => 54, 'counts_in_gpa' => true],
            ['name' => 'F', 'points' => 0.00, 'min_score' => 0, 'max_score' => 49, 'counts_in_gpa' => true],
            ['name' => 'FX', 'points' => 0.00, 'min_score' => null, 'max_score' => null, 'counts_in_gpa' => true],
            ['name' => 'IC', 'points' => null, 'min_score' => null, 'max_score' => null, 'counts_in_gpa' => false],
            ['name' => 'W', 'points' => null, 'min_score' => null, 'max_score' => null, 'counts_in_gpa' => false],
            ['name' => 'Pending', 'points' => null, 'min_score' => null, 'max_score' => null, 'counts_in_gpa' => false, 'is_pending_default' => true],
        ];

        foreach ($grades as $index => $grade) {
            Grade::updateOrCreate(['name' => $grade['name']], $grade + ['order' => $index + 1, 'is_pending_default' => false]);
        }
        $failGrade = Grade::where('name', 'F')->first();
        FailingGradeSetting::firstOrCreate(['grade_id' => $failGrade->id]);
    }

    private function seedYear(): Year
    {
        return Year::firstOrCreate(
            ['year' => '2025-2026'],
            [
                'first_semester_status' => SemesterStatus::OPEN_REGISTRATION,
                'second_semester_status' => SemesterStatus::DISABLED,
                'summer_semester_status' => SemesterStatus::DISABLED,
            ]
        );
    }

    /**
     * @param  array<string, mixed>  $refs
     */
    private function seedFees(array $refs): void
    {
        foreach ($refs['levels'] as $level) {
            RegistrationFee::updateOrCreate(
                ['specialization_id' => $refs['specialization']->id, 'level_id' => $level->id],
                [
                    'hour_payment' => self::HOUR_PAYMENT,
                    'ministerial_payment' => self::MINISTERIAL_PAYMENT,
                    'hour_payment_remaining' => 0,
                    'ministerial_payment_remaining' => 0,
                    'student_registration_hour' => 18,
                    'total_student_payment' => (18 * self::HOUR_PAYMENT) + self::MINISTERIAL_PAYMENT,
                    'number_of_students_per_section' => 40,
                ]
            );
        }
    }

    /**
     * @param  array<string, mixed>  $refs
     * @return \Illuminate\Support\Collection<int, Course>
     */
    private function seedCourses(array $refs): \Illuminate\Support\Collection
    {
        $catalogue = [
            // [code, name, hours, level index, arabic semester, optional]
            ['CS101', 'مقدمة في البرمجة', 3, 1, 'الأول', false],
            ['CS102', 'رياضيات متقطعة', 3, 1, 'الأول', false],
            ['CS103', 'أساسيات الحاسب', 2, 1, 'الأول', false],
            ['CS104', 'مهارات الاتصال', 2, 1, 'الأول', true],
            ['CS105', 'لغة إنجليزية', 2, 1, 'الأول', true],
            ['CS111', 'هياكل البيانات', 3, 1, 'الثاني', false],
            ['CS112', 'الجبر الخطي', 3, 1, 'الثاني', false],
            ['CS201', 'قواعد البيانات', 3, 2, 'الأول', false],
            ['CS202', 'الخوارزميات', 3, 2, 'الأول', false],
            ['CS203', 'نظم التشغيل', 3, 2, 'الأول', true],
        ];

        $courses = collect($catalogue)->map(function (array $row) use ($refs) {
            [$code, $name, $hours, $levelIndex, $semester, $optional] = $row;

            return Course::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'hours' => $hours,
                    'is_selected' => $optional,
                    'is_active' => true,
                    'specialization_id' => $refs['specialization']->id,
                    'level_id' => $refs['levels'][$levelIndex]->id,
                    'semester' => $semester,
                ]
            );
        })->keyBy('code');

        // Data structures builds on intro programming; algorithms builds on data structures.
        $this->linkPrerequisite($courses['CS111'], $courses['CS101']);
        $this->linkPrerequisite($courses['CS202'], $courses['CS111']);

        return $courses;
    }

    private function linkPrerequisite(Course $course, Course $prerequisite): void
    {
        if (! $course->prerequisites()->where('prerequisite_course_id', $prerequisite->id)->exists()) {
            $course->prerequisites()->attach($prerequisite->id);
        }
    }

    private function seedAdvisor(): AcademicAdvisor
    {
        return AcademicAdvisor::firstOrCreate(
            ['username' => 'advisor1'],
            [
                'name' => 'د. أحمد عبد الرحمن',
                'password' => Hash::make(self::PASSWORD),
                'max_students' => 100,
                'is_active' => true,
            ]
        );
    }

    /**
     * @param  array<string, mixed>  $refs
     * @param  \Illuminate\Support\Collection<int, Course>  $courses
     */
    private function seedStudents(array $refs, Year $year, $courses, AcademicAdvisor $advisor): void
    {
        $wallet = app(WalletService::class);
        $billing = app(RegistrationBillingService::class);

        // 1) Clean slate with money in the wallet — registration should just work.
        $ready = $this->makeStudent('CS250001', 'منة الله شريف', $refs, $year, $advisor, 'female');
        $this->fund($ready, 4000, $year);

        // 2) Owes money — the fee gate must block every registration route.
        $blocked = $this->makeStudent('CS250002', 'يوسف مصطفى', $refs, $year, $advisor, 'male');
        $this->ticket($blocked, $year, 3100, 'مصاريف تسجيل - الفرقة الأولى', 'pending');
        $this->ticket($blocked, $year, 250, 'مصاريف أخرى - كتب دراسية', 'pending');

        // 3) Registered themself and is waiting on staff approval — nothing charged yet.
        $pending = $this->makeStudent('CS250003', 'سلمى عادل', $refs, $year, $advisor, 'female');
        $this->fund($pending, 4000, $year);
        $this->registration($pending, $year, [$courses['CS101'], $courses['CS102']], RegistrationStatus::PENDING);

        // 4) Approved and already charged — use it to watch add/remove settle the difference.
        $approved = $this->makeStudent('CS250004', 'كريم هشام', $refs, $year, $advisor, 'male');
        $this->fund($approved, 4000, $year);
        $approvedRegistration = $this->registration(
            $approved, $year, [$courses['CS101'], $courses['CS103']], RegistrationStatus::APPROVED
        );
        $billing->settle($approvedRegistration->refresh());

        // 5) Nothing owed, but the wallet cannot cover a term — approval must be refused.
        $broke = $this->makeStudent('CS250005', 'نور الدين طارق', $refs, $year, $advisor, 'male');
        $this->fund($broke, 200, $year);
        $this->registration($broke, $year, [$courses['CS101'], $courses['CS102']], RegistrationStatus::PENDING);

        // 6) Carries history and warnings, so the dashboard has a CGPA to draw.
        $warned = $this->makeStudent('CS250006', 'هبة سامي', $refs, $year, $advisor, 'female');
        $this->fund($warned, 4000, $year);
        $this->seedHistory($warned, $year, $courses);

        foreach ([['danger', 'انخفاض المعدل التراكمي عن 2.0'], ['warning', 'تعثر في مادة أساسية']] as [$type, $reason]) {
            StudentWarning::firstOrCreate(
                ['student_id' => $warned->id, 'reason' => $reason],
                ['type' => $type === 'danger' ? StudentWarningType::DANGER : StudentWarningType::WARNING, 'is_active' => true]
            );
        }

        unset($wallet);
    }

    /**
     * @param  array<string, mixed>  $refs
     */
    private function makeStudent(
        string $username,
        string $name,
        array $refs,
        Year $year,
        AcademicAdvisor $advisor,
        string $gender
    ): Student {
        return Student::firstOrCreate(
            ['username' => $username],
            [
                'name' => $name,
                'certificate_type_id' => $refs['certificateType']->id,
                'national_id' => '3'.substr($username, -7).str_pad((string) crc32($username) % 1000000, 6, '0', STR_PAD_LEFT),
                'gender' => $gender,
                'status' => StudentStatus::REGISTERED,
                'study_status' => StudyStatus::FRESHMAN,
                'application_category' => ApplicationCategory::DIRECT,
                'department_id' => $refs['department']->id,
                'level_id' => $refs['levels'][1]->id,
                'year_id' => $year->id,
                'semester' => Semester::FIRST->value,
                'academic_advisor_id' => $advisor->id,
                'password' => self::PASSWORD,
                'plain_password' => self::PASSWORD,
                'military_education_passed' => false,
            ]
        );
    }

    private function fund(Student $student, float $amount, Year $year): void
    {
        $wallet = app(WalletService::class);

        if ($wallet->getBalance($student) > 0) {
            return;
        }

        $ticket = $this->ticket($student, $year, $amount, 'مصاريف تسجيل - الفرقة الأولى', 'paid');

        $wallet->deposit(
            student: $student,
            amount: $amount,
            yearId: $year->id,
            semester: Semester::FIRST,
            reason: 'إيداع مبلغ مالي من سداد حافظة',
            reference: $ticket,
        );
    }

    private function ticket(Student $student, Year $year, float $amount, string $name, string $status): StudentFeeTicket
    {
        return StudentFeeTicket::firstOrCreate(
            ['student_id' => $student->id, 'fee_name' => $name, 'amount' => $amount],
            [
                'ticket_number' => date('ymdHis').$student->username.random_int(10, 99),
                'fee_type' => 'registration',
                'fee_id' => 0,
                'status' => $status,
                'paid_at' => $status === 'paid' ? now() : null,
                'year_id' => $year->id,
                'semester' => Semester::FIRST->value,
                'specialization_id' => $student->department?->specialization_id,
                'level_id' => $student->level_id,
                'department_id' => $student->department_id,
            ]
        );
    }

    /**
     * @param  array<int, Course>  $courses
     */
    private function registration(Student $student, Year $year, array $courses, RegistrationStatus $status): Registration
    {
        $pendingGrade = Grade::where('is_pending_default', true)->first();

        $registration = Registration::firstOrCreate(
            [
                'student_id' => $student->id,
                'year_id' => $year->id,
                'semester' => Semester::FIRST->value,
            ],
            ['status' => $status]
        );

        foreach ($courses as $course) {
            RegistrationCourse::firstOrCreate(
                ['registration_id' => $registration->id, 'course_id' => $course->id],
                ['grade_id' => $pendingGrade->id]
            );
        }

        return $registration;
    }

    /**
     * A finished earlier term, so cumulative GPA and the transcript have something to show.
     *
     * @param  \Illuminate\Support\Collection<int, Course>  $courses
     */
    private function seedHistory(Student $student, Year $currentYear, $courses): void
    {
        $pastYear = Year::firstOrCreate(
            ['year' => '2024-2025'],
            [
                'first_semester_status' => SemesterStatus::DISABLED,
                'second_semester_status' => SemesterStatus::DISABLED,
                'summer_semester_status' => SemesterStatus::DISABLED,
            ]
        );

        $registration = Registration::firstOrCreate(
            [
                'student_id' => $student->id,
                'year_id' => $pastYear->id,
                'semester' => Semester::FIRST->value,
            ],
            ['status' => RegistrationStatus::APPROVED]
        );

        $results = [['CS101', 'C'], ['CS102', 'D'], ['CS103', 'F']];

        foreach ($results as [$code, $gradeName]) {
            RegistrationCourse::firstOrCreate(
                ['registration_id' => $registration->id, 'course_id' => $courses[$code]->id],
                ['grade_id' => Grade::where('name', $gradeName)->value('id')]
            );
        }

        unset($currentYear);
    }

    /**
     * Registers two venues and a small conflict-free lecture schedule for the
     * first-year first-semester courses so the scheduling screens have data.
     */
    private function seedScheduling(array $refs, Year $year, \Illuminate\Support\Collection $courses): void
    {
        $auditorium = Venue::firstOrCreate(
            ['name' => 'مدرج أ'],
            ['type' => VenueType::AUDITORIUM, 'capacity' => 300, 'is_active' => true],
        );

        $lab = Venue::firstOrCreate(
            ['name' => 'معمل 1'],
            ['type' => VenueType::LAB, 'capacity' => 40, 'is_active' => true],
        );

        $department = $refs['department'];

        app(StudentSectionDistributionService::class)->distribute($refs['specialization']->id, $refs['levels'][1]->id);

        $plan = [
            ['CS101', $auditorium->id, DayOfWeek::SUNDAY, '09:00', '10:30'],
            ['CS101', $auditorium->id, DayOfWeek::TUESDAY, '11:00', '12:30'],
            ['CS102', $auditorium->id, DayOfWeek::SUNDAY, '11:00', '12:30'],
            ['CS103', $lab->id, DayOfWeek::MONDAY, '09:00', '10:30'],
        ];

        foreach ($plan as [$code, $venueId, $day, $start, $end]) {
            $course = $courses[$code];
            $course->departments()->syncWithoutDetaching([$department->id]);

            $schedule = LectureSchedule::firstOrCreate(
                [
                    'course_id' => $course->id,
                    'venue_id' => $venueId,
                    'day' => $day->value,
                    'start_time' => $start,
                    'year_id' => $year->id,
                ],
                ['end_time' => $end, 'section_numbers' => [1]],
            );
        }
    }

    /**
     * A full-term exam scenario: one committee holding the demo students
     * (added by code) with its own timetable, published so the student
     * portal shows a real table.
     */
    private function seedExams(array $refs, Year $year, \Illuminate\Support\Collection $courses): void
    {
        $auditorium = Venue::firstOrCreate(
            ['name' => 'مدرج أ'],
            ['type' => VenueType::AUDITORIUM, 'capacity' => 300, 'is_active' => true],
        );

        $semester = CourseSemesterMapper::toEnum((string) $courses['CS101']->semester) ?? Semester::FIRST;
        $examService = app(ExamScheduleService::class);

        $committee = ExamCommittee::where('year_id', $year->id)
            ->where('semester', $semester->value)
            ->where('name', 'لجنة 1')
            ->first();

        if ($committee !== null) {
            return;
        }

        $committee = $examService->createCommittee([
            'year_id' => $year->id,
            'semester' => $semester,
            'venue_id' => $auditorium->id,
            'name' => 'لجنة 1',
            'capacity' => 100,
        ]);

        $examService->addStudentsByCodes($committee, Student::where('username', 'like', 'CS25%')->pluck('username')->all());

        $plan = [
            ['CS101', '2026-01-18', '09:00', '11:00'],
            ['CS102', '2026-01-20', '11:00', '13:00'],
        ];

        foreach ($plan as [$code, $date, $start, $end]) {
            try {
                $examService->createSession($committee, [
                    'course_id' => $courses[$code]->id,
                    'type' => ExamType::REGULAR,
                    'exam_date' => $date,
                    'start_time' => $start,
                    'end_time' => $end,
                ]);
            } catch (\App\Exceptions\ExamScheduleException) {
                // Skipped when the demo audience has no examinees for the course.
            }
        }

        try {
            $examService->publish($committee->fresh());
        } catch (\App\Exceptions\ExamScheduleException) {
            // Left as draft when the demo data is not publishable.
        }
    }

    private function seedDiscounts(Year $year): void
    {
        $discounts = app(\App\Services\DiscountService::class);
        $granter = \App\Models\User::first();
        $semester = $year->getCurrentSemester();

        $owed = Student::where('username', 'CS250002')->first();
        $warned = Student::where('username', 'CS250006')->first();

        if ($owed !== null && ! \App\Models\StudentDiscount::where('decision_number', 'قرار-٤٥١')->exists()) {
            $discounts->grant([
                'student_id' => $owed->id,
                'scope' => \App\Enums\DiscountScope::Registration->value,
                'year_id' => $year->id,
                'semester' => $semester?->value,
                'mode' => \App\Enums\DiscountMode::Fixed->value,
                'value' => '500.00',
                'reason' => 'حالة إنسانية — قرار مجلس الكلية',
                'decision_number' => 'قرار-٤٥١',
            ], $granter);
        }

        if ($warned !== null && ! \App\Models\StudentDiscount::where('decision_number', 'قرار-٥٠٢')->exists()) {
            $discounts->grant([
                'student_id' => $warned->id,
                'scope' => \App\Enums\DiscountScope::Registration->value,
                'year_id' => $year->id,
                'semester' => $semester?->value,
                'mode' => \App\Enums\DiscountMode::Percentage->value,
                'value' => '25.00',
                'reason' => 'خصم تفوق نسبي',
                'decision_number' => 'قرار-٥٠٢',
            ], $granter);
        }
    }
}
