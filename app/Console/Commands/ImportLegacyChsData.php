<?php

namespace App\Console\Commands;

use App\Enums\AcademicAdvisingStatus;
use App\Enums\ExamResultStatus;
use App\Enums\Semester;
use App\Enums\SemesterStatus;
use App\Enums\Student\ApplicationCategory;
use App\Enums\Student\EnlistmentStatus;
use App\Enums\Student\StudentStatus;
use App\Enums\Student\StudyStatus;
use App\Enums\TermOutcome;
use App\Models\Grade;
use Illuminate\Console\Command;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ImportLegacyChsData extends Command
{
    protected $signature = 'legacy:import-chs
        {--connection=chs : Connection holding the old CHS tables (a "chs" connection is derived from mysql when not configured)}
        {--photos-path= : Folder containing the old uploads/photos/students tree (defaults to ../chs/storage/app/public)}
        {--hash-rounds=10 : bcrypt cost used when hashing the old plain-text student passwords}
        {--force : Wipe the current academic/financial data without asking}';

    protected $description = 'مسح بيانات الطلاب والدراسة والمالية الحالية ونقل بيانات النظام القديم (chs) بالكامل';

    /**
     * Tables kept untouched by the wipe: staff accounts, access control, system settings and the grading scale.
     *
     * @var list<string>
     */
    private const KEPT_TABLES = [
        'migrations', 'users', 'roles', 'permissions', 'model_has_roles', 'model_has_permissions', 'role_has_permissions',
        'academic_advisors', 'instructors', 'settings', 'grades', 'failing_grade_settings', 'improvement_grade_settings',
        'levels', 'cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens',
        'notifications', 'push_subscriptions',
    ];

    /**
     * Old specialization → specialization definition. The code is the student-code prefix used by the old system.
     *
     * @var array<string, array{name: string, code: string, course_type: string}>
     */
    private const SPECIALIZATIONS = [
        'عربي' => ['name' => 'عربي', 'code' => 'A', 'course_type' => 'NA'],
        'انجليزي' => ['name' => 'انجليزي', 'code' => 'E', 'course_type' => 'E'],
    ];

    /**
     * Old study group → level position (levels are ordered by id).
     *
     * @var array<string, int>
     */
    private const STUDY_GROUPS = ['الاولي' => 1, 'الثانية' => 2, 'الثالثة' => 3, 'الرابعة' => 4, 'خريج' => 4];

    /**
     * Earned hours needed to enter each level in the old promotion rules.
     *
     * @var array<int, int|null>
     */
    private const LEVEL_START_HOURS = [1 => null, 2 => 27, 3 => 60, 4 => 93];

    /**
     * Old elective-course allowance per curriculum semester (1..8), from DataTrait::getElectiveCourseCount.
     *
     * @var array<int, int>
     */
    private const ELECTIVE_COUNTS = [1 => 1, 2 => 1, 3 => 0, 4 => 0, 5 => 2, 6 => 1, 7 => 1, 8 => 2];

    private const SEMESTERS = [
        'ترم أول' => Semester::FIRST,
        'ترم ثاني' => Semester::SECOND,
        'ترم صيفي' => Semester::SUMMER,
        'year' => Semester::FIRST,
    ];

    private const STUDENT_STATUSES = [
        'مقيد' => StudentStatus::REGISTERED,
        'خريجين' => StudentStatus::GRADUATED,
        'مفصولين' => StudentStatus::DISMISSED,
        'سحب ملف' => StudentStatus::WITHDRAWN,
        'عذر' => StudentStatus::EXCUSED,
        'وقف قيد' => StudentStatus::SUSPENDED,
    ];

    private const STUDY_STATUSES = [
        'مستجد' => StudyStatus::FRESHMAN,
        'باقي' => StudyStatus::REMAINING,
        'من الخارج' => StudyStatus::EXTERNAL,
    ];

    private const APPLICATION_CATEGORIES = [
        'مرشح' => ApplicationCategory::NOMINATED,
        'محول' => ApplicationCategory::TRANSFERRED,
        'مباشر' => ApplicationCategory::DIRECT,
        'مفصول' => ApplicationCategory::DISMISSED,
        'مفصول مره واحده' => ApplicationCategory::DISMISSED,
    ];

    private const ENLISTMENT_STATUSES = [
        'له حق التأجيل' => EnlistmentStatus::DEFERMENT,
        'اعفاء مؤقت' => EnlistmentStatus::TEMPORARY_EXEMPTION,
        'اعفاء نهائي' => EnlistmentStatus::FINAL_EXEMPTION,
        'ادى الخدمة' => EnlistmentStatus::SERVED,
    ];

    private const PAYMENT_METHODS = [
        'كاش' => 'cash',
        'كريدت' => 'credit',
        'كاش/ كريدت' => 'both',
        'خصم' => 'discount',
        'Excep' => 'discount',
    ];

    private const DISCOUNT_SCOPES = [
        'دراسية' => 'registration',
        'محفظة' => 'registration',
        'خدمات تعليمية' => 'registration',
        'ادارية' => 'additional',
        'اخرى' => 'additional',
    ];

    private const CHUNK = 1000;

    private ConnectionInterface $legacy;

    private string $now;

    /** @var array<string, int> */
    private array $yearIds = [];

    /** @var array<string, array{specialization_id: int, department_id: int}> */
    private array $specializations = [];

    /** @var array<int, int> level position → level id */
    private array $levelIds = [];

    /** @var array<string, int> */
    private array $courseIds = [];

    /** @var array<string, int> */
    private array $gradeIds = [];

    /** @var array<string, int> */
    private array $studentIds = [];

    /** @var array<string, array{specialization: string, level: int, department_id: int, specialization_id: int, gender: ?string}> */
    private array $studentProfiles = [];

    /** @var array<string, array<string, int>> student code → normalized year → level position */
    private array $studentYearLevels = [];

    /** @var array<string, int> */
    private array $userIds = [];

    /** @var array<string, int> */
    private array $advisorIds = [];

    /** @var array<string, int> "deptCode|levelPos" → registration_fees id */
    private array $registrationFeeIds = [];

    /** @var array<string, int> "yearId|semester" → term_closures id */
    private array $closureIds = [];

    /** @var array{year: string, semester: Semester}|null */
    private ?array $currentTerm = null;

    /** @var array<string, int> */
    private array $skipped = [];

    /** @var array<string, array<string, true>> */
    private array $uniqueValues = [];

    public function handle(): int
    {
        ini_set('memory_limit', '-1');
        $this->legacy = $this->legacyConnection();
        $this->now = now()->toDateTimeString();

        if (! $this->option('force') && ! $this->confirm('سيتم مسح كل بيانات الطلاب والدراسة والمالية الحالية. هل تريد المتابعة؟')) {
            return self::FAILURE;
        }

        $steps = [
            'مسح البيانات الحالية' => fn () => $this->wipe(),
            'السنوات الدراسية' => fn () => $this->importYears(),
            'التخصصات والشعب والفرق' => fn () => $this->importStructure(),
            'المقررات والمتطلبات' => fn () => $this->importCourses(),
            'إعدادات الرسوم والساعات' => fn () => $this->importFeeSettings(),
            'الموظفون والمرشدون' => fn () => $this->mapStaff(),
            'الطلاب' => fn () => $this->importStudents(),
            'التجنيد' => fn () => $this->importEnlistments(),
            'التسجيلات والدرجات' => fn () => $this->importRegistrations(),
            'إغلاق الترمات والإنذارات' => fn () => $this->importTermHistory(),
            'المعادلات والأعذار والملاحظات' => fn () => $this->importStudentRecords(),
            'الحوافظ والمدفوعات' => fn () => $this->importFeeTickets(),
            'المحافظ وحركاتها' => fn () => $this->importWallets(),
            'الخصومات' => fn () => $this->importDiscounts(),
            'اليوميات وإعدادات الإيصالات' => fn () => $this->importDailyPayments(),
            'صور الطلاب' => fn () => $this->copyPhotos(),
        ];

        foreach ($steps as $label => $step) {
            $started = microtime(true);
            $this->components->task($label, function () use ($step): bool {
                $step();

                return true;
            });
            $this->line(sprintf('    %.1fs', microtime(true) - $started));
        }

        foreach ($this->skipped as $reason => $count) {
            $this->warn("تم تجاهل {$count}: {$reason}");
        }

        $this->info('تم نقل بيانات النظام القديم بنجاح.');

        return self::SUCCESS;
    }

    private function legacyConnection(): ConnectionInterface
    {
        $name = (string) $this->option('connection');

        if (config("database.connections.{$name}") === null) {
            config(["database.connections.{$name}" => array_merge(config('database.connections.mysql'), ['database' => $name])]);
        }

        return DB::connection($name);
    }

    private function wipe(): void
    {
        $connection = DB::connection();
        $schema = $connection->getDriverName() === 'sqlite' ? null : $connection->getDatabaseName();

        Schema::disableForeignKeyConstraints();

        foreach (Schema::getTableListing($schema, schemaQualified: false) as $table) {
            if (! in_array($table, self::KEPT_TABLES, true)) {
                DB::table($table)->truncate();
            }
        }

        Schema::enableForeignKeyConstraints();

        DB::table('notifications')->where('notifiable_type', '!=', \App\Models\User::class)->delete();
        DB::table('push_subscriptions')->where('subscribable_type', '!=', \App\Models\User::class)->delete();
        DB::table('academic_advisors')->update(['current_students' => 0]);
    }

    private function importYears(): void
    {
        $raw = collect()
            ->merge($this->legacy->table('registration')->distinct()->pluck('year'))
            ->merge($this->legacy->table('registration_years')->distinct()->pluck('year'))
            ->merge($this->legacy->table('payment_tickets')->distinct()->pluck('year'))
            ->merge($this->legacy->table('students_wallet_transaction')->distinct()->pluck('year'))
            ->merge($this->legacy->table('payments_administrative_expenses')->distinct()->pluck('year'))
            ->merge($this->legacy->table('payments_extra_fees')->distinct()->pluck('year'))
            ->merge($this->legacy->table('students_discounts')->distinct()->pluck('year'))
            ->merge($this->legacy->table('students_excuses')->distinct()->pluck('year'))
            ->merge($this->legacy->table('students_notes')->distinct()->pluck('year'))
            ->merge($this->legacy->table('students_semesters')->distinct()->pluck('year'))
            ->merge($this->legacy->table('students')->distinct()->pluck('registration_date')->map(fn ($year) => $year.'/'.($year + 1)));

        $years = $raw->filter()->map(fn (string $year) => $this->normalizeYear($year))
            ->filter(fn (string $year) => preg_match('/^\d{4}\/\d{4}$/', $year) === 1)->unique()->sort()->values();

        $current = $this->legacy->table('registration')->where('grade', 'P')
            ->select('year', 'semester')->distinct()->get()
            ->sortByDesc(fn (object $term) => $this->normalizeYear($term->year).$this->semester($term->semester)->order())
            ->first();

        if ($current !== null) {
            $this->currentTerm = ['year' => $this->normalizeYear($current->year), 'semester' => $this->semester($current->semester)];
        }

        foreach ($years as $year) {
            $statuses = ['first_semester_status' => SemesterStatus::DISABLED->value, 'second_semester_status' => SemesterStatus::DISABLED->value, 'summer_semester_status' => SemesterStatus::DISABLED->value];

            if ($this->currentTerm !== null && $this->currentTerm['year'] === $year) {
                $column = match ($this->currentTerm['semester']) {
                    Semester::FIRST => 'first_semester_status',
                    Semester::SECOND => 'second_semester_status',
                    Semester::SUMMER => 'summer_semester_status',
                };
                $statuses[$column] = SemesterStatus::CLOSED_REGISTRATION->value;
            }

            $this->yearIds[$year] = DB::table('years')->insertGetId(array_merge([
                'year' => $year,
                'academic_advising_status' => AcademicAdvisingStatus::CLOSED->value,
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ], $statuses));
        }
    }

    private function importStructure(): void
    {
        $levels = DB::table('levels')->orderBy('id')->pluck('id')->values();

        if ($levels->count() < 4) {
            DB::table('levels')->truncate();
            $names = [1 => 'الفرقة الأولى', 2 => 'الفرقة الثانية', 3 => 'الفرقة الثالثة', 4 => 'الفرقة الرابعة'];
            foreach ($names as $name) {
                DB::table('levels')->insert(['name' => $name, 'created_at' => $this->now, 'updated_at' => $this->now]);
            }
            $levels = DB::table('levels')->orderBy('id')->pluck('id')->values();
        }

        foreach ([1, 2, 3, 4] as $position) {
            $this->levelIds[$position] = $levels[$position - 1];
            DB::table('levels')->where('id', $this->levelIds[$position])->update(['start_hours' => self::LEVEL_START_HOURS[$position]]);
        }

        foreach (self::SPECIALIZATIONS as $specialization => $definition) {
            $specializationId = DB::table('specializations')->insertGetId([
                'name' => $definition['name'],
                'code' => $definition['code'],
                'course_code' => $definition['course_type'],
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]);
            $departmentId = DB::table('departments')->insertGetId([
                'specialization_id' => $specializationId,
                'name' => $definition['name'],
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]);

            foreach ($this->levelIds as $levelId) {
                DB::table('department_level')->insert(['level_id' => $levelId, 'department_id' => $departmentId, 'created_at' => $this->now, 'updated_at' => $this->now]);
            }

            $this->specializations[$specialization] = ['specialization_id' => $specializationId, 'department_id' => $departmentId];
        }

        foreach ([1, 2, 3, 4] as $position) {
            foreach ([Semester::FIRST, Semester::SECOND] as $semester) {
                $curriculumSemester = ($position - 1) * 2 + $semester->order();
                DB::table('course_registration_settings')->insert([
                    'level_id' => $this->levelIds[$position],
                    'term_type' => $semester->value,
                    'max_optional_courses' => self::ELECTIVE_COUNTS[$curriculumSemester],
                    'created_at' => $this->now,
                    'updated_at' => $this->now,
                ]);
            }
        }

        $this->gradeIds = DB::table('grades')->pluck('id', 'name')->all();
        $pending = Grade::query()->where('is_pending_default', true)->value('id');
        if ($pending !== null) {
            $this->gradeIds['P'] = $pending;
        }
    }

    private function importCourses(): void
    {
        $specializationByType = collect(self::SPECIALIZATIONS)->mapWithKeys(fn (array $definition, string $specialization) => [$definition['course_type'] => $this->specializations[$specialization]]);

        foreach ($this->legacy->table('courses')->get() as $course) {
            $curriculumSemester = (int) $course->semester;
            $specializationIds = $specializationByType[$course->type] ?? null;

            if ($specializationIds === null || $curriculumSemester < 1) {
                $this->skip('مقرر بنوع أو ترم غير معروف');

                continue;
            }

            $fullCode = $course->full_code ?: $course->type.$course->code;
            $this->courseIds[$fullCode] = DB::table('courses')->insertGetId([
                'code' => $fullCode,
                'name' => trim($course->name),
                'hours' => $course->hours,
                'is_selected' => (bool) $course->elective,
                'is_active' => true,
                'specialization_id' => $specializationIds['specialization_id'],
                'level_id' => $this->levelIds[(int) ceil($curriculumSemester / 2)] ?? null,
                'semester' => $curriculumSemester % 2 === 1 ? 'الأول' : 'الثاني',
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]);

            DB::table('course_department')->insert(['course_id' => $this->courseIds[$fullCode], 'department_id' => $specializationIds['department_id'], 'created_at' => $this->now, 'updated_at' => $this->now]);
        }

        $pairs = [];
        foreach ($this->legacy->table('prerequisite')->get() as $prerequisite) {
            $courseId = $this->courseIds[$prerequisite->main_cousre_code] ?? null;
            $requiredId = $this->courseIds[$prerequisite->required_cousrse_code] ?? null;

            if ($courseId === null || $requiredId === null) {
                $this->skip('متطلب سابق لمقرر غير موجود');

                continue;
            }

            $pairs["{$courseId}|{$requiredId}"] = ['course_id' => $courseId, 'prerequisite_course_id' => $requiredId, 'created_at' => $this->now, 'updated_at' => $this->now];
        }
        DB::table('course_prerequisites')->insert(array_values($pairs));
    }

    private function importFeeSettings(): void
    {
        $hourLimits = (array) $this->legacy->table('students_registration_hour')->orderBy('id')->first();
        $tables = ['عربي' => 'hour_payment_arabic', 'انجليزي' => 'hour_payment_english'];
        $columns = [1 => 'first', 2 => 'second', 3 => 'third', 4 => 'fourth'];

        foreach ($tables as $specialization => $table) {
            $rows = $this->legacy->table($table)->get()->keyBy('id');
            $specializationIds = $this->specializations[$specialization];

            foreach ($columns as $position => $column) {
                $this->registrationFeeIds[self::SPECIALIZATIONS[$specialization]['code']."|{$position}"] = DB::table('registration_fees')->insertGetId([
                    'specialization_id' => $specializationIds['specialization_id'],
                    'level_id' => $this->levelIds[$position],
                    'hour_payment' => $rows[1]->{$column} ?? 0,
                    'ministerial_payment' => $rows[2]->{$column} ?? 0,
                    'hour_payment_remaining' => $rows[3]->{$column} ?? 0,
                    'ministerial_payment_remaining' => $rows[4]->{$column} ?? 0,
                    'number_of_students_per_section' => (int) ($rows[5]->{$column} ?? 0),
                    'total_student_payment' => $rows[6]->{$column} ?? 0,
                    'student_registration_hour' => $hourLimits["study_group_{$position}"] ?? 0,
                    'created_at' => $this->now,
                    'updated_at' => $this->now,
                ]);

                foreach (Semester::cases() as $semester) {
                    $maxHours = $semester === Semester::SUMMER ? ($hourLimits['summer'] ?? null) : ($hourLimits["study_group_{$position}"] ?? null);

                    if ($maxHours === null) {
                        continue;
                    }

                    DB::table('registration_hour_limits')->insert([
                        'specialization_id' => $specializationIds['specialization_id'],
                        'level_id' => $this->levelIds[$position],
                        'semester' => $semester->value,
                        'max_hours' => $maxHours,
                        'created_at' => $this->now,
                        'updated_at' => $this->now,
                    ]);
                }
            }
        }
    }

    private function mapStaff(): void
    {
        $usersByEmail = DB::table('users')->pluck('id', 'email')->mapWithKeys(fn ($id, $email) => [Str::lower(trim($email)) => $id]);

        foreach ($this->legacy->table('users')->where('role', '!=', 'student')->get(['username', 'email']) as $legacyUser) {
            $userId = $usersByEmail[Str::lower(trim((string) $legacyUser->email))] ?? null;
            if ($userId !== null) {
                $this->userIds[$legacyUser->username] = $userId;
            }
        }

        $this->advisorIds = DB::table('academic_advisors')->pluck('id', 'username')->all();

        foreach ($this->legacy->table('academic_advisors')->get() as $legacyAdvisor) {
            $advisorId = $this->advisorIds[$legacyAdvisor->username] ?? null;

            if ($advisorId === null) {
                $this->skip('مرشد أكاديمي غير موجود في النظام الجديد');

                continue;
            }

            DB::table('academic_advisors')->where('id', $advisorId)->update(['max_students' => max(0, (int) $legacyAdvisor->max_students)]);

            DB::table('academic_advisor_assignments')->insert([
                'academic_advisor_id' => $advisorId,
                'specialization_id' => $this->specializations[$legacyAdvisor->specialization]['specialization_id'] ?? null,
                'department_id' => null,
                'level_id' => isset(self::STUDY_GROUPS[$legacyAdvisor->study_group]) ? $this->levelIds[self::STUDY_GROUPS[$legacyAdvisor->study_group]] : null,
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]);
        }
    }

    private function importStudents(): void
    {
        $legacyStudents = $this->legacy->table('students')->get()->map(fn (object $row) => [$row, null])
            ->merge($this->legacy->table('deleted_students')->get()->map(fn (object $row) => [$row, $this->now]));

        $certificateTypes = $this->lookupTable('certificate_types', $legacyStudents->map(fn (array $pair) => $this->clean($pair[0]->certificate_obtained) ?? 'غير محدد'),
            fn (string $name) => ['total_score' => $legacyStudents->filter(fn (array $pair) => ($this->clean($pair[0]->certificate_obtained) ?? 'غير محدد') === $name)->max(fn (array $pair) => (float) $pair[0]->certificate_degree_total) ?: 410]);
        $countries = $this->lookupTable('countries', $legacyStudents->map(fn (array $pair) => $this->clean($pair[0]->birth_country)));
        $nationalities = $this->lookupTable('nationalities', $legacyStudents->map(fn (array $pair) => $this->clean($pair[0]->nationality)));

        foreach ($certificateTypes as $certificateTypeId) {
            foreach ($this->specializations as $specializationIds) {
                DB::table('certificate_type_department')->insert(['certificate_type_id' => $certificateTypeId, 'department_id' => $specializationIds['department_id'], 'created_at' => $this->now, 'updated_at' => $this->now]);
            }
        }

        $cities = [];
        foreach ($legacyStudents as [$row]) {
            $country = $this->clean($row->birth_country);
            $province = $this->clean($row->birth_province);
            if ($country !== null && $province !== null && ! isset($cities["{$country}|{$province}"])) {
                $cities["{$country}|{$province}"] = DB::table('cities')->insertGetId(['name' => $province, 'country_id' => $countries[$country], 'created_at' => $this->now, 'updated_at' => $this->now]);
            }
        }

        $sectionNumbers = [];
        foreach ($this->legacy->table('section_number')->get() as $row) {
            $key = $this->normalizeYear($row->year).$this->semester($row->semester)->order();
            if (ctype_digit((string) $row->section_number) && (! isset($sectionNumbers[$row->student_code]) || $sectionNumbers[$row->student_code][0] <= $key)) {
                $sectionNumbers[$row->student_code] = [$key, (int) $row->section_number];
            }
        }

        foreach ($this->legacy->table('registration_years')->get() as $row) {
            if (isset(self::STUDY_GROUPS[$row->study_group])) {
                $this->studentYearLevels[$row->student_code][$this->normalizeYear($row->year)] = self::STUDY_GROUPS[$row->study_group];
            }
        }

        $rounds = (int) $this->option('hash-rounds');
        $rows = [];

        foreach ($legacyStudents as [$row, $deletedAt]) {
            $specialization = isset($this->specializations[$row->specialization]) ? $row->specialization : 'عربي';
            $specializationIds = $this->specializations[$specialization];
            $levelPosition = self::STUDY_GROUPS[$row->study_group] ?? 1;
            $gender = match (trim((string) $row->gender)) {
                'ذكر' => 'male',
                'أنثى', 'انثى' => 'female',
                default => null,
            };
            $country = $this->clean($row->birth_country);
            $province = $this->clean($row->birth_province);
            $enrollmentYear = $this->normalizeYear($row->registration_date.'/'.($row->registration_date + 1));
            $plainPassword = (string) $row->password;

            $this->studentProfiles[$row->username] = [
                'specialization' => self::SPECIALIZATIONS[$specialization]['code'],
                'specialization_id' => $specializationIds['specialization_id'],
                'department_id' => $specializationIds['department_id'],
                'level' => $levelPosition,
                'gender' => $gender,
            ];

            $rows[] = [
                'name' => trim($row->name),
                'image' => $this->clean($row->photo) ? 'students/'.basename($row->photo) : null,
                'religion' => $this->clean($row->religion),
                'birth_date' => $this->birthDate($row->birth_date, $row->national_id),
                'certificate_type_id' => $certificateTypes[$this->clean($row->certificate_obtained) ?? 'غير محدد'],
                'graduation_date' => $row->certificate_obtained_date ? $row->certificate_obtained_date.'-07-01' : null,
                'seat_number' => $this->clean($row->certificate_seating_number),
                'score' => $row->certificate_degree,
                'application_category' => (self::APPLICATION_CATEGORIES[trim((string) $row->apply_classification)] ?? null)?->value,
                'country_id' => $country !== null ? $countries[$country] : null,
                'city_id' => $country !== null && $province !== null ? $cities["{$country}|{$province}"] : null,
                'address' => $this->clean($row->address),
                'nationality_id' => ($nationality = $this->clean($row->nationality)) !== null ? $nationalities[$nationality] : null,
                'is_foreign' => trim((string) $row->immigrant_student) === 'وافد',
                'national_id' => $this->uniqueValue('national_id', $this->clean($row->national_id) ?? 'غير مسجل', $row->username, required: true),
                'national_id_place' => $this->clean($row->issuer_national_number),
                'email' => $this->uniqueValue('email', $this->clean($row->email), $row->username),
                'phone' => $this->uniqueValue('phone', $this->clean($row->mobile), $row->username),
                'landline_phone' => $this->clean($row->landline_phone),
                'guardian_job' => $this->clean($row->father_profession),
                'guardian_phone_1' => $this->clean($row->parents_phone1),
                'guardian_phone_2' => $this->clean($row->parents_phone2),
                'gender' => $gender,
                'status' => (self::STUDENT_STATUSES[trim((string) $row->student_classification)] ?? null)?->value,
                'status_notes' => $this->studentNotes($row),
                'department_id' => $specializationIds['department_id'],
                'level_id' => $this->levelIds[$levelPosition],
                'section_number' => $sectionNumbers[$row->username][1] ?? null,
                'study_status' => (self::STUDY_STATUSES[trim((string) $row->studying_status)] ?? null)?->value,
                'username' => $row->username,
                'password' => Hash::make($plainPassword, ['rounds' => $rounds]),
                'plain_password' => $plainPassword,
                'academic_advisor_id' => $this->advisorIds[$row->academic_advisor] ?? null,
                'military_education_passed' => in_array(trim((string) $row->military_education), ['مجتاز', 'معفي'], true),
                'year_id' => $this->yearIds[$enrollmentYear] ?? null,
                'semester' => Semester::FIRST->value,
                'deleted_at' => $deletedAt,
                'created_at' => $this->date($row->created_at) ?? $this->now,
                'updated_at' => $this->date($row->updated_at) ?? $this->date($row->created_at) ?? $this->now,
            ];

            if (count($rows) === 500) {
                DB::table('students')->insert($rows);
                $rows = [];
            }
        }

        DB::table('students')->insert($rows);

        $this->studentIds = DB::table('students')->pluck('id', 'username')->all();

        DB::table('students')->whereNull('deleted_at')->whereNotNull('academic_advisor_id')
            ->selectRaw('academic_advisor_id, COUNT(*) as total')->groupBy('academic_advisor_id')->get()
            ->each(fn (object $count) => DB::table('academic_advisors')->where('id', $count->academic_advisor_id)->update(['current_students' => $count->total]));
    }

    private function studentNotes(object $row): ?string
    {
        $graduation = collect([$this->clean($row->semester_graduated ?? null), $this->clean((string) ($row->year_graduated ?? ''))])->filter()->implode(' ');

        return collect([
            $this->clean($row->classification_notes),
            $this->clean($row->apply_classification_notes) ? 'ملاحظات التقديم: '.$this->clean($row->apply_classification_notes) : null,
            $this->clean($row->notes ?? null),
            $graduation !== '' ? 'التخرج: '.$graduation : null,
            $this->clean($row->note_graduation ?? null),
        ])->filter()->implode("\n") ?: null;
    }

    private function importEnlistments(): void
    {
        $rows = [];

        foreach ($this->legacy->table('students')->get() as $row) {
            $status = self::ENLISTMENT_STATUSES[trim((string) $row->enlistment_status)] ?? null;
            $militaryNumber = $this->clean($row->military_number);
            $fields = [$status, $militaryNumber, $this->clean($row->recruitment_area), $this->clean($row->decision_number), $this->date($row->decision_date), $this->date($row->expiry_date), $this->clean($row->recruitment_notes), $this->clean($row->position_of_recruitment)];

            if (collect($fields)->filter()->isEmpty() || ! isset($this->studentIds[$row->username])) {
                continue;
            }

            $parts = $militaryNumber !== null ? explode('/', $militaryNumber) : [];
            $isStructured = count($parts) === 3;

            $rows[] = [
                'student_id' => $this->studentIds[$row->username],
                'status' => $status?->value,
                'military_number_serial' => $isStructured ? trim($parts[0]) : null,
                'military_number_center' => $isStructured ? trim($parts[1]) : null,
                'military_number_year' => $isStructured ? trim($parts[2]) : null,
                'recruitment_area' => $this->clean($row->recruitment_area),
                'decision_number' => $this->clean($row->decision_number),
                'decision_date' => $this->date($row->decision_date),
                'exemption_expiry_date' => $this->date($row->expiry_date),
                'notes' => collect([
                    ! $isStructured && $militaryNumber !== null ? 'الرقم العسكري: '.$militaryNumber : null,
                    $this->clean($row->position_of_recruitment) ? 'موقف التجنيد: '.$this->clean($row->position_of_recruitment) : null,
                    $this->clean($row->recruitment_notes),
                    trim((string) $row->enlistment_status) === 'مجند' ? 'مجند' : null,
                ])->filter()->implode("\n") ?: null,
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ];
        }

        $this->insertChunked('student_enlistments', $rows);
    }

    private function importRegistrations(): void
    {
        $termMeta = [];
        foreach ($this->legacy->table('registration_semester')->get() as $row) {
            $termMeta[$row->student_code.'|'.$this->termKey($row->year, $row->semester)] = $row;
        }

        $charged = [];
        foreach ($this->legacy->table('students_payments')->get() as $row) {
            $charged[$row->student_code.'|'.$this->termKey($row->year, $row->semester)] = $row->payment;
        }

        $registrations = [];
        foreach ($this->legacy->table('registration')->select('student_code', 'year', 'semester')->distinct()->cursor() as $row) {
            $studentId = $this->studentIds[$row->student_code] ?? null;
            $key = $row->student_code.'|'.$this->termKey($row->year, $row->semester);

            if ($studentId === null) {
                $this->skip('تسجيل لطالب غير موجود');

                continue;
            }

            $meta = $termMeta[$key] ?? null;
            $createdBy = $meta?->created_by;

            $registrations[] = [
                'student_id' => $studentId,
                'year_id' => $this->yearIds[$this->normalizeYear($row->year)],
                'semester' => $this->semester($row->semester)->value,
                'status' => 'approved',
                'charged_amount' => $charged[$key] ?? 0,
                'created_by_user_id' => $this->userIds[$createdBy] ?? null,
                'created_by_advisor_id' => $this->advisorIds[$createdBy] ?? null,
                'approved_by_user_id' => $this->userIds[$createdBy] ?? null,
                'approved_by_advisor_id' => $this->advisorIds[$createdBy] ?? null,
                'created_at' => $this->date($meta?->created_at) ?? $this->now,
                'updated_at' => $this->date($meta?->created_at) ?? $this->now,
            ];
        }

        $this->insertChunked('registrations', $registrations);
        unset($registrations, $termMeta, $charged);

        $registrationIds = [];
        foreach (DB::table('registrations')->select('id', 'student_id', 'year_id', 'semester')->cursor() as $registration) {
            $registrationIds["{$registration->student_id}|{$registration->year_id}|{$registration->semester}"] = $registration->id;
        }

        $rows = [];
        foreach ($this->legacy->table('registration')->orderBy('id')->cursor() as $row) {
            $studentId = $this->studentIds[$row->student_code] ?? null;
            if ($studentId === null) {
                continue;
            }

            $courseId = $this->courseIds[$row->course_code] ?? null;
            $gradeId = $this->gradeIds[trim($row->grade)] ?? null;

            if ($courseId === null || $gradeId === null) {
                $this->skip('مادة مسجلة بكود مقرر أو تقدير غير معروف');

                continue;
            }

            $written = $this->score($row->written);
            $coursework = $this->score($row->yearly_performance_score);
            $examStatus = ExamResultStatus::fromSheetValue(trim((string) $row->written)) ?? ExamResultStatus::fromSheetValue(trim((string) $row->yearly_performance_score));
            $yearId = $this->yearIds[$this->normalizeYear($row->year)];

            $rows[] = [
                'registration_id' => $registrationIds["{$studentId}|{$yearId}|{$this->semester($row->semester)->value}"],
                'course_id' => $courseId,
                'grade_id' => $gradeId,
                'written_score' => $written,
                'coursework_score' => $coursework,
                'total_score' => $written !== null && $coursework !== null ? min(100, $written + $coursework) : null,
                'exam_status' => $examStatus?->value,
                'result_note' => $this->clean($row->note) !== null ? Str::limit(trim($row->note), 250) : null,
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ];

            if (count($rows) >= self::CHUNK) {
                DB::table('registration_courses')->insert($rows);
                $rows = [];
            }
        }

        DB::table('registration_courses')->insert($rows);
    }

    private function importTermHistory(): void
    {
        $terms = DB::table('registrations')->select('year_id', 'semester')->distinct()->get();
        $currentYearId = $this->currentTerm !== null ? $this->yearIds[$this->currentTerm['year']] : null;

        foreach ($terms as $term) {
            if ($term->year_id === $currentYearId && $term->semester === $this->currentTerm['semester']->value) {
                continue;
            }

            $this->closureIds["{$term->year_id}|{$term->semester}"] = DB::table('term_closures')->insertGetId([
                'year_id' => $term->year_id, 'semester' => $term->semester, 'closed_by' => null, 'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
            DB::table('result_publications')->insert([
                'year_id' => $term->year_id, 'semester' => $term->semester, 'published_by' => null, 'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
        }

        $history = $this->legacy->table('students_semesters')->get()->groupBy('student_code');
        $records = [];
        $warnedClosures = [];

        foreach ($history as $code => $terms) {
            $studentId = $this->studentIds[$code] ?? null;
            if ($studentId === null) {
                continue;
            }

            $warnings = 0;
            $seen = [];
            $sorted = $terms->sortBy(fn (object $term) => $this->normalizeYear($term->year).$this->semester($term->semester)->order())->values();

            foreach ($sorted as $index => $term) {
                $semester = $this->semester($term->semester);
                $closureId = $this->closureIds[$this->yearIds[$this->normalizeYear($term->year)].'|'.$semester->value] ?? null;

                if ($closureId === null || isset($seen[$closureId])) {
                    continue;
                }
                $seen[$closureId] = true;

                $before = $warnings;
                $recovered = $term->CGPA >= 2 || $term->earned_hours >= 105;

                if ((int) $term->warning === 1) {
                    $outcome = TermOutcome::WARNED;
                    $warnings++;
                    $warnedClosures[$code][] = $closureId;
                } elseif ($semester === Semester::SUMMER) {
                    $outcome = TermOutcome::NO_CHANGE;
                    $warnings = $recovered ? 0 : $warnings;
                } elseif ($index === 0) {
                    $outcome = TermOutcome::FIRST_TERM;
                } elseif ($warnings > 0) {
                    $outcome = TermOutcome::WARNING_REDUCED;
                    $warnings--;
                } else {
                    $outcome = TermOutcome::NO_CHANGE;
                }

                $records[] = [
                    'term_closure_id' => $closureId,
                    'student_id' => $studentId,
                    'cgpa' => min(4, max(0, round((float) $term->CGPA, 2))),
                    'earned_hours' => max(0, (int) round($term->earned_hours)),
                    'outcome' => $outcome->value,
                    'note' => null,
                    'warnings_before' => min(255, $before),
                    'warnings_after' => min(255, $warnings),
                    'created_at' => $this->now,
                    'updated_at' => $this->now,
                ];
            }
        }

        $this->insertChunked('student_term_records', $records);
        unset($records, $history);

        $latestClosure = $this->closureIds === [] ? null : max($this->closureIds);
        $warnings = [];

        foreach ($this->legacy->table('students_current_warning')->where('warning', '>', 0)->get() as $row) {
            $studentId = $this->studentIds[$row->student_code] ?? null;
            if ($studentId === null) {
                continue;
            }

            $closures = array_slice(array_reverse($warnedClosures[$row->student_code] ?? []), 0, (int) $row->warning);

            for ($i = 0; $i < (int) $row->warning; $i++) {
                $warnings[] = [
                    'student_id' => $studentId,
                    'term_closure_id' => $closures[$i] ?? $latestClosure,
                    'type' => 'warning',
                    'reason' => 'إنذار أكاديمي (منقول من النظام القديم)',
                    'is_active' => true,
                    'created_at' => $this->now,
                    'updated_at' => $this->now,
                ];
            }
        }

        foreach ($this->legacy->table('students_alerts')->get() as $alert) {
            $studentId = $this->studentIds[$alert->student_code] ?? null;
            if ($studentId === null) {
                continue;
            }

            $warnings[] = [
                'student_id' => $studentId,
                'term_closure_id' => null,
                'type' => $alert->status === 'danger' ? 'danger' : 'warning',
                'reason' => trim($alert->category).': '.trim($alert->reason),
                'is_active' => true,
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ];
        }

        $this->insertChunked('student_warnings', $warnings);
    }

    private function importStudentRecords(): void
    {
        $equivalencies = [];
        foreach ($this->legacy->table('transferred_students_courses')->get() as $row) {
            $studentId = $this->studentIds[$row->student_code] ?? null;
            $courseId = $this->courseIds[$row->course_code] ?? null;
            $gradeId = $this->gradeIds[trim($row->grade)] ?? null;

            if ($studentId === null || $courseId === null || $gradeId === null) {
                $this->skip('مادة معادلة لطالب أو مقرر أو تقدير غير معروف');

                continue;
            }

            $equivalencies["{$studentId}|{$courseId}"] = ['student_id' => $studentId, 'course_id' => $courseId, 'grade_id' => $gradeId, 'notes' => null, 'created_at' => $this->now, 'updated_at' => $this->now];
        }
        $this->insertChunked('transfer_equivalencies', array_values($equivalencies));

        $excuses = [];
        foreach ($this->legacy->table('students_excuses')->get() as $row) {
            $studentId = $this->studentIds[$row->student_code] ?? null;
            if ($studentId === null) {
                continue;
            }

            $excuses[] = [
                'student_id' => $studentId,
                'year_id' => $this->yearIds[$this->normalizeYear($row->year)],
                'semester' => $this->semester($row->semester)->value,
                'type' => $row->type === 'وقف قيد' ? 'suspension' : ($row->semester === 'year' ? 'suspension' : 'term'),
                'reason' => Str::limit(trim($row->excuse), 250),
                'excused_course_ids' => null,
                'created_by' => null,
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ];
        }
        $this->insertChunked('student_excuses', $excuses);

        $notes = [];
        foreach ($this->legacy->table('students_notes')->get() as $row) {
            $studentId = $this->studentIds[$row->student_code] ?? null;
            if ($studentId === null || $this->clean($row->note) === null) {
                continue;
            }

            $semester = $this->semester($row->semester)->value;
            $key = $studentId.'|'.$this->normalizeYear($row->year).'|'.$semester;
            $text = isset($notes[$key]) ? $notes[$key]['note'].' - '.trim($row->note) : trim($row->note);

            $notes[$key] = [
                'student_id' => $studentId,
                'year_id' => $this->yearIds[$this->normalizeYear($row->year)],
                'semester' => $semester,
                'note' => Str::limit($text, 250),
                'uploaded_by' => null,
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ];
        }
        $this->insertChunked('student_term_notes', array_values($notes));
    }

    private function importFeeTickets(): void
    {
        $rows = [];
        $usedNumbers = [];
        $usedReceipts = [];

        $push = function (array $ticket, string $studentCode, string $year) use (&$rows, &$usedNumbers): void {
            $studentId = $this->studentIds[$studentCode] ?? null;
            $profile = $this->studentProfiles[$studentCode] ?? null;

            if ($studentId === null || $profile === null) {
                $this->skip('حافظة لطالب غير موجود');

                return;
            }

            $number = $ticket['ticket_number'];
            while (isset($usedNumbers[$number])) {
                $number .= '-1';
            }
            $usedNumbers[$number] = true;

            $levelPosition = $this->studentYearLevels[$studentCode][$year] ?? $profile['level'];

            if ($ticket['fee_type'] === 'registration') {
                $ticket['fee_id'] = $this->registrationFeeIds[$profile['specialization']."|{$levelPosition}"];
            }

            $rows[] = array_merge($ticket, [
                'ticket_number' => $number,
                'student_id' => $studentId,
                'year_id' => $this->yearIds[$year] ?? null,
                'specialization_id' => $profile['specialization_id'],
                'level_id' => $this->levelIds[$levelPosition],
                'department_id' => $profile['department_id'],
                'gender' => $profile['gender'],
            ]);

            if (count($rows) >= self::CHUNK) {
                DB::table('student_fee_tickets')->insert($rows);
                $rows = [];
            }
        };

        foreach ($this->legacy->table('payment_tickets')->cursor() as $row) {
            $year = $this->ticketYear($row);
            $receipt = $this->clean($row->ministerial_receipt);
            if ($receipt !== null && isset($usedReceipts[$receipt])) {
                $receipt = null;
            }
            if ($receipt !== null) {
                $usedReceipts[$receipt] = true;
            }

            $feeType = in_array(trim($row->type), ['دراسية', 'محفظة'], true) ? 'registration' : 'other';

            $push(array_merge($this->ticketPayment($row, $year), [
                'ticket_number' => $row->ticket_id,
                'fee_type' => $feeType,
                'fee_id' => 0,
                'fee_name' => match (trim($row->type)) {
                    'دراسية' => 'حافظة دراسية',
                    'محفظة' => 'حافظة محفظة',
                    default => $this->clean($row->note) ?? 'رسوم أخرى',
                },
                'amount' => $row->amount,
                'ministerial_receipt_number' => $receipt,
                'semester' => $this->semester($row->semester)->value,
                'notes' => $this->clean($row->note),
                'fee_details' => null,
            ]), $row->student_code, $year);
        }

        $breakdown = ['insurance' => 'تأمين', 'profile_expenses' => 'مصاريف ملف', 'registration_fees' => 'رسوم قيد', 'card_and_email' => 'كارنيه وبريد إلكتروني', 'renew_card_and_email' => 'تجديد كارنيه وبريد إلكتروني', 'military_expenses' => 'تربية عسكرية'];

        foreach ($this->legacy->table('payments_administrative_expenses')->cursor() as $row) {
            $year = $this->ticketYear($row);
            $details = collect($breakdown)->filter(fn (string $label, string $column) => (float) $row->{$column} > 0)
                ->map(fn (string $label, string $column) => ['name' => $label, 'amount' => (float) $row->{$column}])->values()->all();

            $push(array_merge($this->ticketPayment($row, $year), [
                'ticket_number' => $row->ticket_id,
                'fee_type' => 'other',
                'fee_id' => 0,
                'fee_name' => 'مصروفات إدارية',
                'amount' => $row->amount,
                'ministerial_receipt_number' => null,
                'semester' => Semester::FIRST->value,
                'notes' => null,
                'fee_details' => json_encode(['items' => $details], JSON_UNESCAPED_UNICODE),
            ]), $row->student_code, $year);
        }

        foreach ($this->legacy->table('payments_extra_fees')->cursor() as $row) {
            $year = $this->ticketYear($row);

            $push(array_merge($this->ticketPayment($row, $year), [
                'ticket_number' => $row->ticket_id,
                'fee_type' => 'other',
                'fee_id' => 0,
                'fee_name' => trim($row->type) ?: 'رسوم إضافية',
                'amount' => $row->amount,
                'ministerial_receipt_number' => null,
                'semester' => Semester::FIRST->value,
                'notes' => null,
                'fee_details' => null,
            ]), $row->student_code, $year);
        }

        DB::table('student_fee_tickets')->insert($rows);
    }

    /**
     * Status and payment columns shared by the three old ticket tables.
     *
     * @return array<string, mixed>
     */
    private function ticketPayment(object $row, string $year): array
    {
        $method = self::PAYMENT_METHODS[trim((string) $row->payment_type)] ?? null;
        $isCurrentYear = $this->currentTerm !== null && $this->currentTerm['year'] === $year;
        $status = $row->used ? 'paid' : ($isCurrentYear ? 'pending' : 'cancelled');
        $visa = $this->clean((string) ($row->visa_number ?? ''));

        return [
            'original_amount' => null,
            'discount_amount' => 0,
            'status' => $status,
            'payment_method' => $row->used ? $method : null,
            'cash_amount' => $row->used ? ($row->cash_amount ?? ($method === 'cash' ? $row->amount : null)) : null,
            'credit_amount' => $row->used ? ($row->credit_amount ?? ($method === 'credit' ? $row->amount : null)) : null,
            'visa_last_four' => $visa !== null ? substr($visa, -4) : null,
            'paid_at' => $row->used ? ($this->date($row->confirmed_at) ?? $this->date($row->date)) : null,
            'created_at' => $this->date($row->created_at) ?? $this->date($row->date),
            'updated_at' => $this->date($row->confirmed_at) ?? $this->date($row->created_at) ?? $this->date($row->date),
        ];
    }

    private function importWallets(): void
    {
        $wallets = [];
        foreach ($this->legacy->table('students_wallet')->get() as $row) {
            $studentId = $this->studentIds[$row->student_code] ?? null;
            if ($studentId === null) {
                $this->skip('محفظة لطالب غير موجود');

                continue;
            }

            $wallets[$studentId] = ['student_id' => $studentId, 'balance' => round((float) $row->amount, 2), 'created_at' => $this->now, 'updated_at' => $this->now];
        }
        $this->insertChunked('student_wallets', array_values($wallets));

        $rows = [];
        foreach ($this->legacy->table('students_wallet_transaction')->orderBy('id')->cursor() as $row) {
            $studentId = $this->studentIds[$row->student_code] ?? null;
            $type = match (trim((string) $row->type)) {
                'ايداع' => 'deposit',
                'سحب' => 'withdrawal',
                default => null,
            };

            if ($studentId === null || $type === null) {
                $this->skip('حركة محفظة لطالب غير موجود أو بنوع غير معروف');

                continue;
            }

            $rows[] = [
                'student_id' => $studentId,
                'year_id' => $this->yearIds[$this->normalizeYear($row->year)] ?? null,
                'semester' => $this->semester($row->semester)->value,
                'amount' => abs((float) $row->amount),
                'type' => $type,
                'reason' => Str::limit(trim((string) $row->reason), 250) ?: '-',
                'created_at' => $this->date($row->date),
                'updated_at' => $this->date($row->date),
            ];

            if (count($rows) >= self::CHUNK) {
                DB::table('wallet_transactions')->insert($rows);
                $rows = [];
            }
        }
        DB::table('wallet_transactions')->insert($rows);
    }

    private function importDiscounts(): void
    {
        $rows = [];
        foreach ($this->legacy->table('students_discounts')->orderBy('id')->get() as $row) {
            $studentId = $this->studentIds[$row->student_code] ?? null;
            if ($studentId === null) {
                $this->skip('خصم لطالب غير موجود');

                continue;
            }

            preg_match('/^\s*(\d+)\s*-/u', (string) $row->reason, $decision);

            $rows[] = [
                'student_id' => $studentId,
                'scope' => self::DISCOUNT_SCOPES[trim($row->type)] ?? 'any',
                'fee_id' => null,
                'year_id' => $this->yearIds[$this->normalizeYear($row->year)] ?? null,
                'semester' => $this->semester($row->semester)->value,
                'mode' => 'fixed',
                'value' => round((float) $row->amount, 2),
                'remaining_amount' => 0,
                'status' => 'exhausted',
                'reason' => Str::limit(trim($row->type).' - '.trim((string) $row->reason), 250),
                'decision_number' => $decision[1] ?? null,
                'created_by' => $this->userIds[$row->created_by] ?? null,
                'created_at' => $this->date($row->created_at) ?? $this->now,
                'updated_at' => $this->date($row->created_at) ?? $this->now,
            ];
        }

        $this->insertChunked('student_discounts', $rows);
    }

    private function importDailyPayments(): void
    {
        $rows = $this->legacy->table('daily_payments_datetime')->orderBy('id')->get()
            ->map(fn (object $row) => [
                'date' => $this->date($row->date),
                'start_date' => $this->date($row->start_date),
                'end_date' => $this->date($row->end_date),
                'created_at' => $this->date($row->start_date),
                'updated_at' => $this->date($row->end_date) ?? $this->date($row->start_date),
            ])->filter(fn (array $row) => $row['date'] !== null && $row['start_date'] !== null)->values()->all();

        $this->insertChunked('daily_payments_datetime', $rows);

        $settings = $this->legacy->table('data')->whereIn('data_key', ['ministerial_receipt_start', 'ministerial_receipt_end'])->pluck('value', 'data_key');
        $lastReceipt = DB::table('student_fee_tickets')->whereNotNull('ministerial_receipt_number')->get(['ministerial_receipt_number'])
            ->max(fn (object $ticket) => (int) $ticket->ministerial_receipt_number);

        if ($settings->isNotEmpty()) {
            DB::table('settings')->update([
                'ministerial_receipt_start' => (int) $settings['ministerial_receipt_start'],
                'ministerial_receipt_end' => (int) $settings['ministerial_receipt_end'],
                'ministerial_receipt_current' => max((int) $lastReceipt, (int) $settings['ministerial_receipt_start'] - 1),
            ]);
        }
    }

    private function copyPhotos(): void
    {
        $source = rtrim($this->option('photos-path') ?: base_path('../chs/storage/app/public'), '/\\');
        $target = storage_path('app/public/students');
        File::ensureDirectoryExists($target);

        $copied = 0;
        foreach (DB::table('students')->whereNotNull('image')->pluck('image') as $image) {
            $from = $source.'/uploads/photos/students/'.basename($image);

            if (File::exists($from)) {
                File::copy($from, $target.'/'.basename($image));
                $copied++;
            } else {
                $this->skip('صورة طالب غير موجودة على القرص');
            }
        }

        $this->line("    {$copied} صورة");
    }

    /**
     * Inserts one row per distinct name into a lookup table and returns name → id.
     *
     * @param  iterable<?string>  $names
     * @param  (callable(string): array<string, mixed>)|null  $extra
     * @return array<string, int>
     */
    private function lookupTable(string $table, iterable $names, ?callable $extra = null): array
    {
        $ids = [];

        foreach (collect($names)->filter()->unique() as $name) {
            $ids[$name] = DB::table($table)->insertGetId(array_merge(
                ['name' => $name, 'created_at' => $this->now, 'updated_at' => $this->now],
                $extra !== null ? $extra($name) : [],
            ));
        }

        return $ids;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function insertChunked(string $table, array $rows): void
    {
        foreach (array_chunk($rows, self::CHUNK) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }

    /**
     * Old years are written "2026/2025"; the new system uses "2025/2026".
     */
    private function normalizeYear(?string $year): string
    {
        $parts = array_map('intval', explode('/', (string) $year));

        if (count($parts) !== 2 || $parts[0] === 0 || $parts[1] === 0) {
            return (string) $year;
        }

        sort($parts);

        if ($parts[1] - $parts[0] !== 1) {
            return '';
        }

        return $parts[0].'/'.$parts[1];
    }

    /**
     * A ticket's academic year, taken from its payment date when the typed year is malformed ("2025/2025").
     */
    private function ticketYear(object $row): string
    {
        $year = $this->normalizeYear($row->year);
        $date = $this->date($row->date);

        if ($year !== '' || $date === null) {
            return $year;
        }

        $calendarYear = (int) substr($date, 0, 4);

        return (int) substr($date, 5, 2) >= 9 ? $calendarYear.'/'.($calendarYear + 1) : ($calendarYear - 1).'/'.$calendarYear;
    }

    private function semester(?string $semester): Semester
    {
        return self::SEMESTERS[trim((string) $semester)] ?? Semester::FIRST;
    }

    private function termKey(string $year, string $semester): string
    {
        return $this->normalizeYear($year).'|'.$this->semester($semester)->value;
    }

    private function score(?string $value): ?float
    {
        $value = trim((string) $value);

        return is_numeric($value) ? min(50, max(0, (float) $value)) : null;
    }

    /**
     * The old tables hold zero or mistyped dates ("0000-00-00", "0009-01-24") that the new timestamp columns reject.
     */
    private function date(?string $value): ?string
    {
        $value = trim((string) $value);
        $year = (int) substr($value, 0, 4);

        return $value === '' || $year < 1970 || $year > 2037 ? null : $value;
    }

    /**
     * Falls back to the birth date encoded in the Egyptian national id (century digit + YYMMDD) when the stored one is invalid.
     */
    private function birthDate(?string $value, ?string $nationalId): ?string
    {
        if ($this->date($value) !== null) {
            return $value;
        }

        if (preg_match('/^([23])(\d{2})(\d{2})(\d{2})\d{7}$/', trim((string) $nationalId), $parts) && checkdate((int) $parts[3], (int) $parts[4], (int) $parts[2])) {
            return ($parts[1] === '3' ? '20' : '19').$parts[2].'-'.$parts[3].'-'.$parts[4];
        }

        return null;
    }

    private function clean(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' || Str::lower($value) === 'null' ? null : $value;
    }

    /**
     * Keeps a value unique across imported students (case-insensitive, as MySQL compares it): a repeated optional
     * value is dropped, a repeated required one is suffixed with the student code.
     */
    private function uniqueValue(string $column, ?string $value, string $studentCode, bool $required = false): ?string
    {
        if ($value === null) {
            return null;
        }

        if (isset($this->uniqueValues[$column][Str::lower($value)])) {
            $this->skip("قيمة مكررة في {$column} (تم ".($required ? 'تمييزها بكود الطالب' : 'تركها فارغة').')');
            $value = $required ? $value.'-'.$studentCode : null;
        }

        if ($value !== null) {
            $this->uniqueValues[$column][Str::lower($value)] = true;
        }

        return $value;
    }

    private function skip(string $reason): void
    {
        $this->skipped[$reason] = ($this->skipped[$reason] ?? 0) + 1;
    }
}
