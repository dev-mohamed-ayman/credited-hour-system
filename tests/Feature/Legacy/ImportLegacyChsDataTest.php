<?php

use App\Enums\SemesterStatus;
use App\Enums\Student\StudentStatus;
use App\Models\AcademicAdvisor;
use App\Models\Course;
use App\Models\Grade;
use App\Models\Registration;
use App\Models\RegistrationCourse;
use App\Models\Student;
use App\Models\StudentFeeTicket;
use App\Models\StudentWallet;
use App\Models\User;
use App\Models\Year;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

/**
 * Creates a loosely typed legacy table from its column names and fills it.
 *
 * @param  list<string>  $columns
 * @param  list<array<string, mixed>>  $rows
 */
function legacyTable(string $name, array $columns, array $rows = []): void
{
    Schema::connection('legacy_chs')->create($name, function (Blueprint $table) use ($columns) {
        foreach ($columns as $column) {
            $table->text($column)->nullable();
        }
    });

    DB::connection('legacy_chs')->table($name)->insert($rows);
}

beforeEach(function () {
    config(['database.connections.legacy_chs' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);

    foreach (['A+' => 4, 'C' => 2.3, 'F' => 0] as $name => $points) {
        Grade::query()->create(['name' => $name, 'points' => $points, 'counts_in_gpa' => true]);
    }
    Grade::query()->create(['name' => 'Pending', 'is_pending_default' => true, 'counts_in_gpa' => false]);

    $this->staff = User::factory()->create(['email' => 'nada@hicis.com']);
    $this->advisor = AcademicAdvisor::query()->create(['name' => 'Sherine', 'username' => 'sherine', 'password' => 'secret', 'max_students' => 10]);

    $studentColumns = ['name', 'username', 'password', 'national_id', 'issuer_national_number', 'cgpa', 'nationality', 'birth_country', 'birth_province', 'birth_date',
        'certificate_obtained', 'certificate_seating_number', 'certificate_degree', 'certificate_degree_total', 'certificate_obtained_date', 'registration_date',
        'apply_classification', 'apply_classification_notes', 'gender', 'religion', 'address', 'landline_phone', 'mobile', 'father_profession', 'parents_phone1',
        'parents_phone2', 'student_classification', 'classification_notes', 'study_group', 'specialization', 'academic_advisor', 'studying_status',
        'immigrant_student', 'email', 'notes', 'military_number', 'recruitment_area', 'enlistment_status', 'position_of_recruitment', 'decision_number',
        'decision_date', 'expiry_date', 'recruitment_notes', 'military_education', 'semester_graduated', 'year_graduated', 'note_graduation', 'photo',
        'created_at', 'created_by', 'updated_at'];
    $student = fn (array $overrides) => array_merge(array_fill_keys($studentColumns, null), [
        'name' => 'طالب', 'password' => 'Plain123', 'nationality' => 'مصري', 'birth_country' => 'مصر', 'birth_province' => 'القاهرة', 'birth_date' => '2004-01-01',
        'certificate_obtained' => 'ثانويه عامه ادبي', 'certificate_degree' => 300, 'certificate_degree_total' => 410, 'certificate_obtained_date' => 2022,
        'registration_date' => 2022, 'apply_classification' => 'مرشح', 'gender' => 'ذكر', 'religion' => 'مسلم', 'student_classification' => 'مقيد',
        'study_group' => 'الثالثة', 'specialization' => 'عربي', 'studying_status' => 'مستجد', 'immigrant_student' => 'غير وافد', 'created_at' => '2022-09-01 10:00:00',
    ], $overrides);

    legacyTable('students', $studentColumns, [
        $student(['username' => 'A221001', 'national_id' => '30401010101011', 'mobile' => '01000000001', 'academic_advisor' => 'sherine',
            'enlistment_status' => 'له حق التأجيل', 'military_number' => '476/351/2004', 'military_education' => 'مجتاز', 'photo' => 'uploads/photos/students/A221001-2022.jpg']),
        $student(['username' => 'E221002', 'national_id' => '30401010101012', 'specialization' => 'انجليزي', 'gender' => 'أنثى', 'student_classification' => 'خريجين',
            'study_group' => 'خريج', 'semester_graduated' => 'الربيع', 'year_graduated' => 2025, 'birth_date' => '0004-01-01', 'created_at' => '0009-01-24 10:02:00']),
    ]);
    legacyTable('deleted_students', array_values(array_diff($studentColumns, ['semester_graduated', 'year_graduated', 'note_graduation'])), [
        array_diff_key($student(['username' => 'A221003', 'national_id' => 'NULL', 'mobile' => 'NULL']), array_flip(['semester_graduated', 'year_graduated', 'note_graduation'])),
        array_diff_key($student(['username' => 'A221004', 'national_id' => 'Null', 'mobile' => 'Null']), array_flip(['semester_graduated', 'year_graduated', 'note_graduation'])),
    ]);

    legacyTable('courses', ['type', 'code', 'name', 'semester', 'hours', 'is_selected', 'elective', 'full_code'], [
        ['type' => 'NA', 'code' => '112', 'name' => 'مبادئ الاقتصاد', 'semester' => '1', 'hours' => 3, 'is_selected' => 1, 'elective' => 0, 'full_code' => 'NA112'],
        ['type' => 'NA', 'code' => '213', 'name' => 'الاقتصاد الجزئي', 'semester' => '4', 'hours' => 3, 'is_selected' => 0, 'elective' => 1, 'full_code' => 'NA213'],
        ['type' => 'E', 'code' => '112', 'name' => 'Economics', 'semester' => '1', 'hours' => 3, 'is_selected' => 1, 'elective' => 0, 'full_code' => 'E112'],
    ]);
    legacyTable('prerequisite', ['main_cousre_code', 'required_cousrse_code'], [['main_cousre_code' => 'NA213', 'required_cousrse_code' => 'NA112']]);

    $registration = ['id', 'student_code', 'course_code', 'year', 'semester', 'yearly_performance_score', 'written', 'grade', 'note'];
    legacyTable('registration', $registration, [
        ['id' => 1, 'student_code' => 'A221001', 'course_code' => 'NA112', 'year' => '2023/2022', 'semester' => 'ترم أول', 'yearly_performance_score' => '45', 'written' => '50', 'grade' => 'A+', 'note' => null],
        ['id' => 2, 'student_code' => 'A221001', 'course_code' => 'NA213', 'year' => '2023/2022', 'semester' => 'ترم ثاني', 'yearly_performance_score' => 'غائب', 'written' => 'غائب', 'grade' => 'F', 'note' => 'غائب بدون عذر'],
        ['id' => 3, 'student_code' => 'A221001', 'course_code' => 'NA213', 'year' => '2026/2025', 'semester' => 'ترم أول', 'yearly_performance_score' => null, 'written' => null, 'grade' => 'P', 'note' => null],
        ['id' => 4, 'student_code' => 'X999999', 'course_code' => 'NA112', 'year' => '2023/2022', 'semester' => 'ترم أول', 'yearly_performance_score' => '30', 'written' => '30', 'grade' => 'C', 'note' => null],
    ]);
    legacyTable('registration_semester', ['student_code', 'year', 'semester', 'guidance', 'payment', 'created_at', 'created_by'], [
        ['student_code' => 'A221001', 'year' => '2023/2022', 'semester' => 'ترم أول', 'guidance' => 1, 'payment' => 1, 'created_at' => '2022-10-01 09:00:00', 'created_by' => 'sherine'],
    ]);
    legacyTable('registration_years', ['student_code', 'year', 'study_group', 'studying_status'], [
        ['student_code' => 'A221001', 'year' => '2023/2022', 'study_group' => 'الاولي', 'studying_status' => 'مستجد'],
    ]);
    legacyTable('students_payments', ['student_code', 'year', 'semester', 'hours', 'hour_payment', 'ministerial_payment', 'payment', 'paid_payments'], [
        ['student_code' => 'A221001', 'year' => '2023/2022', 'semester' => 'ترم أول', 'hours' => 3, 'hour_payment' => 500, 'ministerial_payment' => 300, 'payment' => 1800, 'paid_payments' => 1800],
    ]);
    legacyTable('section_number', ['student_code', 'year', 'semester', 'study_group', 'specialization', 'section_number'], [
        ['student_code' => 'A221001', 'year' => '2026/2025', 'semester' => 'ترم أول', 'study_group' => 'الثالثة', 'specialization' => 'عربي', 'section_number' => '7'],
    ]);
    legacyTable('students_semesters', ['student_code', 'year', 'semester', 'GPA', 'CGPA', 'earned_hours', 'total_earned_hours', 'warning'], [
        ['student_code' => 'A221001', 'year' => '2023/2022', 'semester' => 'ترم أول', 'GPA' => 4, 'CGPA' => 4, 'earned_hours' => 3, 'total_earned_hours' => 0, 'warning' => 0],
        ['student_code' => 'A221001', 'year' => '2023/2022', 'semester' => 'ترم ثاني', 'GPA' => 0, 'CGPA' => 1.9, 'earned_hours' => 3, 'total_earned_hours' => 0, 'warning' => 1],
    ]);
    legacyTable('students_current_warning', ['student_code', 'warning'], [['student_code' => 'A221001', 'warning' => 1], ['student_code' => 'E221002', 'warning' => -1]]);
    legacyTable('students_alerts', ['id', 'student_code', 'category', 'reason', 'status', 'created_by'], [
        ['id' => 1, 'student_code' => 'A221001', 'category' => 'شئون الطلاب', 'reason' => 'احضار 6 جند', 'status' => 'danger', 'created_by' => 'nada'],
    ]);
    legacyTable('transferred_students_courses', ['student_code', 'course_code', 'grade'], [['student_code' => 'A221001', 'course_code' => 'NA112', 'grade' => 'C']]);
    legacyTable('students_excuses', ['student_code', 'year', 'semester', 'type', 'excuse'], [
        ['student_code' => 'A221001', 'year' => '2025/2024', 'semester' => 'year', 'type' => 'وقف قيد', 'excuse' => 'ظروف مرضية'],
    ]);
    legacyTable('students_notes', ['student_code', 'year', 'semester', 'note'], [['student_code' => 'A221001', 'year' => '2023/2022', 'semester' => 'ترم أول', 'note' => 'تظلم']]);

    $ticket = ['ticket_id', 'ministerial_receipt', 'student_code', 'type', 'amount', 'cash_amount', 'credit_amount', 'date', 'used', 'payment_type', 'visa_number', 'year', 'semester', 'note', 'created_at', 'created_by', 'confirmed_at', 'confirmed_by'];
    legacyTable('payment_tickets', $ticket, [
        ['ticket_id' => '221001A221001', 'ministerial_receipt' => '310005', 'student_code' => 'A221001', 'type' => 'محفظة', 'amount' => 2000, 'cash_amount' => null, 'credit_amount' => null, 'date' => '2022-10-01', 'used' => 1, 'payment_type' => 'كاش', 'visa_number' => null, 'year' => '2023/2022', 'semester' => 'ترم أول', 'note' => null, 'created_at' => '2022-10-01 09:00:00', 'created_by' => 'nada', 'confirmed_at' => '2022-10-01 09:05:00', 'confirmed_by' => 'nada'],
        ['ticket_id' => '251001A221001', 'ministerial_receipt' => null, 'student_code' => 'A221001', 'type' => 'اخرى', 'amount' => 150, 'cash_amount' => null, 'credit_amount' => null, 'date' => '2025-10-01', 'used' => 0, 'payment_type' => null, 'visa_number' => null, 'year' => '2026/2025', 'semester' => 'ترم أول', 'note' => null, 'created_at' => '2025-10-01 09:00:00', 'created_by' => 'nada', 'confirmed_at' => null, 'confirmed_by' => null],
    ]);
    legacyTable('payments_administrative_expenses', ['ticket_id', 'student_code', 'amount', 'date', 'year', 'payment_type', 'visa_number', 'used', 'insurance', 'profile_expenses', 'registration_fees', 'card_and_email', 'renew_card_and_email', 'military_expenses', 'created_at', 'created_by', 'confirmed_at', 'confirmed_by'], [
        ['ticket_id' => '241002A221001', 'student_code' => 'A221001', 'amount' => 500, 'date' => '2024-10-02', 'year' => '2025/2025', 'payment_type' => 'كريدت', 'visa_number' => 12345678, 'used' => 1, 'insurance' => 0, 'profile_expenses' => 0, 'registration_fees' => 300, 'card_and_email' => 200, 'renew_card_and_email' => 0, 'military_expenses' => 0, 'created_at' => '2022-10-02 09:00:00', 'created_by' => 'nada', 'confirmed_at' => '2022-10-02 09:00:00', 'confirmed_by' => 'nada'],
    ]);
    legacyTable('payments_extra_fees', ['ticket_id', 'student_code', 'amount', 'type', 'date', 'year', 'payment_type', 'visa_number', 'used', 'created_at', 'created_by', 'confirmed_at', 'confirmed_by']);
    legacyTable('students_wallet', ['student_code', 'amount'], [['student_code' => 'A221001', 'amount' => 200]]);
    legacyTable('students_wallet_transaction', ['id', 'student_code', 'year', 'semester', 'type', 'date', 'amount', 'reason'], [
        ['id' => 1, 'student_code' => 'A221001', 'year' => '2023/2022', 'semester' => 'ترم أول', 'type' => 'ايداع', 'date' => '2022-10-01 09:05:00', 'amount' => 2000, 'reason' => 'ايداع مبلغ مالي'],
        ['id' => 2, 'student_code' => 'A221001', 'year' => '2023/2022', 'semester' => 'ترم أول', 'type' => 'سحب', 'date' => '2022-10-01 10:00:00', 'amount' => 1800, 'reason' => 'سحب مصاريف دراسية'],
    ]);
    legacyTable('students_discounts', ['id', 'student_code', 'year', 'semester', 'type', 'amount', 'reason', 'created_by', 'created_at'], [
        ['id' => 1, 'student_code' => 'A221001', 'year' => '2023/2022', 'semester' => 'ترم ثاني', 'type' => 'محفظة', 'amount' => 300, 'reason' => '301-تفوق دراسي', 'created_by' => 'nada', 'created_at' => '2023-02-01 10:00:00'],
    ]);
    legacyTable('daily_payments_datetime', ['id', 'date', 'start_date', 'end_date'], [['id' => 1, 'date' => '2022-10-01', 'start_date' => '2022-10-01 08:00:00', 'end_date' => '2022-10-01 15:00:00']]);
    legacyTable('data', ['data_key', 'value', 'sorting_index'], [
        ['data_key' => 'ministerial_receipt_start', 'value' => '310001', 'sorting_index' => 0],
        ['data_key' => 'ministerial_receipt_end', 'value' => '320000', 'sorting_index' => 0],
    ]);
    $fees = fn (array $values) => collect($values)->map(fn (array $row, int $index) => ['id' => $index + 1, 'first' => $row[0], 'second' => $row[1], 'third' => $row[2], 'fourth' => $row[3], 'summer' => 0])->all();
    $feeRows = [[585, 495, 422, 369], [359, 359, 359, 359], [585, 495, 422, 369], [359, 359, 359, 359], [45, 45, 45, 45], [14000, 12000, 10500, 9500]];
    legacyTable('hour_payment_arabic', ['id', 'first', 'second', 'third', 'fourth', 'summer'], $fees($feeRows));
    legacyTable('hour_payment_english', ['id', 'first', 'second', 'third', 'fourth', 'summer'], $fees($feeRows));
    legacyTable('students_registration_hour', ['id', 'study_group_1', 'study_group_2', 'study_group_3', 'study_group_4', 'summer', 'exception_summer'], [
        ['id' => 1, 'study_group_1' => 18, 'study_group_2' => 15, 'study_group_3' => 18, 'study_group_4' => 15, 'summer' => 6, 'exception_summer' => 0],
    ]);
    legacyTable('users', ['username', 'name', 'role', 'email'], [['username' => 'nada', 'name' => 'ندي', 'role' => 'student_affairs', 'email' => 'Nada@hicis.com']]);
    legacyTable('academic_advisors', ['name', 'username', 'study_group', 'specialization', 'studying_status', 'max_students'], [
        ['name' => 'sherine', 'username' => 'sherine', 'study_group' => 'الثالثة', 'specialization' => 'عربي', 'studying_status' => 'مستجد', 'max_students' => 5000],
    ]);

    $specialization = \App\Models\Specialization::query()->create(['name' => 'Demo', 'code' => 'CS']);
    Course::query()->create(['code' => 'OLD-DEMO', 'name' => 'Demo', 'hours' => 3, 'specialization_id' => $specialization->id, 'semester' => 'الأول']);
});

it('replaces the current academic data with the legacy chs data', function () {
    $this->artisan('legacy:import-chs', ['--connection' => 'legacy_chs', '--force' => true, '--hash-rounds' => 4, '--photos-path' => storage_path('missing')])
        ->assertSuccessful();

    expect(Course::query()->where('code', 'OLD-DEMO')->exists())->toBeFalse()
        ->and(Course::query()->pluck('code')->sort()->values()->all())->toBe(['E112', 'NA112', 'NA213'])
        ->and(User::query()->whereKey($this->staff->id)->exists())->toBeTrue();

    expect(Year::query()->orderBy('id')->pluck('year')->all())->toBe(['2022/2023', '2024/2025', '2025/2026']);
    $current = Year::query()->where('year', '2025/2026')->first();
    expect($current->first_semester_status)->toBe(SemesterStatus::CLOSED_REGISTRATION);

    $student = Student::query()->where('username', 'A221001')->firstOrFail();
    expect(Hash::check('Plain123', $student->password))->toBeTrue()
        ->and($student->plain_password)->toBe('Plain123')
        ->and($student->gender)->toBe('male')
        ->and($student->department->specialization->code)->toBe('A')
        ->and($student->section_number)->toBe(7)
        ->and($student->academic_advisor_id)->toBe($this->advisor->id)
        ->and($student->military_education_passed)->toBeTrue()
        ->and($student->image)->toBe('students/A221001-2022.jpg');

    $graduate = Student::query()->where('username', 'E221002')->firstOrFail();
    expect($graduate->status)->toBe(StudentStatus::GRADUATED)
        ->and($graduate->status_notes)->toContain('الربيع 2025')
        ->and($graduate->birth_date)->toStartWith('2004-01-01')
        ->and(Student::onlyTrashed()->count())->toBe(2)
        ->and(Student::onlyTrashed()->whereNull('phone')->count())->toBe(2);

    expect($student->enlistment->military_number_serial)->toBe('476')
        ->and($student->enlistment->military_number_center)->toBe('351')
        ->and($student->enlistment->military_number_year)->toBe('2004');

    $registrations = Registration::query()->where('student_id', $student->id)->orderBy('id')->get();
    expect($registrations)->toHaveCount(3)
        ->and((float) $registrations->first()->charged_amount)->toBe(1800.0);

    $absent = RegistrationCourse::query()->whereHas('course', fn ($query) => $query->where('code', 'NA213'))->with('grade')->orderBy('id')->get();
    expect($absent[0]->grade->name)->toBe('F')
        ->and($absent[0]->exam_status->value ?? $absent[0]->exam_status)->toBe('absent')
        ->and($absent[1]->grade->is_pending_default)->toBeTrue();

    $passed = RegistrationCourse::query()->whereHas('course', fn ($query) => $query->where('code', 'NA112'))->firstOrFail();
    expect((float) $passed->total_score)->toBe(95.0);

    expect(DB::table('term_closures')->count())->toBe(2)
        ->and(DB::table('student_term_records')->where('outcome', 'warned')->count())->toBe(1)
        ->and(DB::table('student_warnings')->where('student_id', $student->id)->whereNotNull('term_closure_id')->where('is_active', true)->count())->toBe(1)
        ->and(DB::table('student_warnings')->where('type', 'danger')->count())->toBe(1);

    $tickets = StudentFeeTicket::query()->orderBy('id')->get();
    expect($tickets)->toHaveCount(3)
        ->and($tickets[0]->fee_type)->toBe('registration')
        ->and($tickets[0]->status)->toBe('paid')
        ->and($tickets[0]->ministerial_receipt_number)->toBe('310005')
        ->and($tickets[1]->status)->toBe('pending')
        ->and($tickets[2]->visa_last_four)->toBe('5678')
        ->and($tickets[2]->year_id)->toBe(Year::query()->where('year', '2024/2025')->value('id'));

    expect((float) StudentWallet::query()->where('student_id', $student->id)->value('balance'))->toBe(200.0)
        ->and(DB::table('wallet_transactions')->count())->toBe(2)
        ->and(DB::table('student_discounts')->value('decision_number'))->toBe('301')
        ->and(DB::table('transfer_equivalencies')->count())->toBe(1)
        ->and(DB::table('student_excuses')->value('type'))->toBe('suspension')
        ->and(DB::table('settings')->value('ministerial_receipt_current'))->toBe(310005)
        ->and($this->advisor->refresh()->current_students)->toBe(1)
        ->and(DB::table('student_activities')->count())->toBe(0);
});
