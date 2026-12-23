<?php

namespace App\Models;

use App\Enums\Student\StudentActivityEvent;
use BackedEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StudentActivity extends Model
{
    /** @use HasFactory<\Database\Factories\StudentActivityFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    public const HIDDEN_VALUE = '[hidden]';

    /**
     * Arabic names of the records whose changes are tracked.
     *
     * @var array<class-string<Model>, string>
     */
    public const SUBJECT_LABELS = [
        Student::class => 'بيانات الطالب',
        Registration::class => 'تسجيل المواد',
        RegistrationCourse::class => 'مادة مسجلة / نتيجة',
        StudentScore::class => 'درجات القبول',
        StudentWarning::class => 'إنذار',
        StudentWallet::class => 'المحفظة',
        WalletTransaction::class => 'حركة محفظة',
        StudentFeeTicket::class => 'إذن دفع / مصروفات',
        StudentDiscount::class => 'خصم',
        StudentTransferRequest::class => 'طلب تحويل',
        StudentWithdrawal::class => 'سحب ملف',
        TransferEquivalency::class => 'معادلة مواد',
        StudentEnlistment::class => 'بيانات التجنيد',
        'App\Models\MilitaryEducationEnrollment' => 'التربية العسكرية',
        ExamCommitteeStudent::class => 'لجنة امتحان',
    ];

    /**
     * Arabic names of the attributes shown in the change details.
     *
     * @var array<string, string>
     */
    public const ATTRIBUTE_LABELS = [
        'name' => 'الاسم',
        'username' => 'كود الطالب',
        'national_id' => 'الرقم القومي',
        'national_id_place' => 'جهة إصدار البطاقة',
        'email' => 'البريد الإلكتروني',
        'phone' => 'الهاتف',
        'landline_phone' => 'الهاتف الأرضي',
        'guardian_job' => 'وظيفة ولي الأمر',
        'guardian_phone_1' => 'هاتف ولي الأمر 1',
        'guardian_phone_2' => 'هاتف ولي الأمر 2',
        'address' => 'العنوان',
        'birth_date' => 'تاريخ الميلاد',
        'religion' => 'الديانة',
        'gender' => 'النوع',
        'image' => 'الصورة',
        'status' => 'الحالة',
        'status_notes' => 'ملاحظات الحالة',
        'study_status' => 'حالة الدراسة',
        'application_category' => 'فئة التقديم',
        'certificate_type_id' => 'نوع الشهادة',
        'graduation_date' => 'تاريخ الحصول على الشهادة',
        'seat_number' => 'رقم الجلوس',
        'score' => 'المجموع',
        'country_id' => 'الدولة',
        'city_id' => 'المدينة',
        'nationality_id' => 'الجنسية',
        'is_foreign' => 'وافد',
        'department_id' => 'الشعبة',
        'level_id' => 'الفرقة',
        'year_id' => 'السنة الدراسية',
        'semester' => 'الترم',
        'section_number' => 'رقم السكشن',
        'academic_advisor_id' => 'المرشد الأكاديمي',
        'military_education_passed' => 'اجتاز التربية العسكرية',
        'password' => 'كلمة المرور',
        'plain_password' => 'كلمة المرور',
        'course_id' => 'المادة',
        'grade_id' => 'التقدير',
        'written_score' => 'درجة التحريري',
        'coursework_score' => 'درجة أعمال السنة',
        'total_score' => 'المجموع الكلي',
        'exam_status' => 'حالة الامتحان',
        'result_note' => 'ملاحظة النتيجة',
        'result_uploaded_at' => 'تاريخ رفع النتيجة',
        'registration_id' => 'رقم التسجيل',
        'balance' => 'الرصيد',
        'amount' => 'المبلغ',
        'type' => 'النوع',
        'reason' => 'السبب',
        'notes' => 'ملاحظات',
        'ticket_number' => 'رقم الإذن',
        'fee_name' => 'البند',
        'paid_at' => 'تاريخ الدفع',
        'refund_status' => 'حالة المستحقات',
        'refund_amount' => 'المستحقات',
        'refunded_amount' => 'المبلغ المصروف',
    ];

    /**
     * Foreign keys whose values are shown as the referenced record's name.
     *
     * @var array<string, array{0: class-string<Model>, 1: string}>
     */
    public const REFERENCES = [
        'department_id' => [Department::class, 'name'],
        'level_id' => [Level::class, 'name'],
        'year_id' => [Year::class, 'year'],
        'course_id' => [Course::class, 'name'],
        'grade_id' => [Grade::class, 'name'],
        'academic_advisor_id' => [AcademicAdvisor::class, 'name'],
        'certificate_type_id' => [CertificateType::class, 'name'],
        'country_id' => [Country::class, 'name'],
        'city_id' => [City::class, 'name'],
        'nationality_id' => [Nationality::class, 'name'],
    ];

    protected $fillable = [
        'student_id',
        'event',
        'subject_type',
        'subject_id',
        'properties',
        'causer_type',
        'causer_id',
        'causer_name',
        'source',
        'url',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'event' => StudentActivityEvent::class,
            'properties' => 'array',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function causer(): MorphTo
    {
        return $this->morphTo();
    }

    public function subjectLabel(): string
    {
        return self::SUBJECT_LABELS[$this->subject_type] ?? class_basename((string) $this->subject_type);
    }

    public function causerTypeLabel(): string
    {
        return match ($this->causer_type) {
            User::class => 'موظف',
            AcademicAdvisor::class => 'مرشد أكاديمي',
            Student::class => 'الطالب',
            default => 'النظام',
        };
    }

    /**
     * Changed attributes ready for display, with foreign keys and enums translated.
     *
     * @param  array<string, array<int|string, string>>  $references  names keyed by attribute then id
     * @return list<array{label: string, old: string, new: string}>
     */
    public function changeRows(array $references = []): array
    {
        $old = $this->properties['old'] ?? [];
        $new = $this->properties['attributes'] ?? [];
        $casts = $this->subjectCasts();
        $rows = [];

        foreach (array_unique([...array_keys($old), ...array_keys($new)]) as $attribute) {
            $rows[] = [
                'label' => self::ATTRIBUTE_LABELS[$attribute] ?? $attribute,
                'old' => $this->displayValue($attribute, $old[$attribute] ?? null, $casts, $references),
                'new' => $this->displayValue($attribute, $new[$attribute] ?? null, $casts, $references),
            ];
        }

        return $rows;
    }

    /**
     * Loads the names behind every referenced id in the given activities with one query per table.
     *
     * @param  iterable<StudentActivity>  $activities
     * @return array<string, array<int|string, string>>
     */
    public static function referenceNames(iterable $activities): array
    {
        $ids = [];

        foreach ($activities as $activity) {
            foreach (['old', 'attributes'] as $side) {
                foreach ($activity->properties[$side] ?? [] as $attribute => $value) {
                    if (isset(self::REFERENCES[$attribute]) && is_scalar($value) && $value !== '') {
                        $ids[$attribute][] = $value;
                    }
                }
            }
        }

        return collect($ids)
            ->map(function (array $values, string $attribute): array {
                [$model, $column] = self::REFERENCES[$attribute];

                return $model::query()->whereKey(array_unique($values))->pluck($column, 'id')->all();
            })
            ->all();
    }

    /**
     * @return array<string, string>
     */
    private function subjectCasts(): array
    {
        $class = $this->subject_type;

        return $class && class_exists($class) ? (new $class)->getCasts() : [];
    }

    /**
     * @param  array<string, string>  $casts
     * @param  array<string, array<int|string, string>>  $references
     */
    private function displayValue(string $attribute, mixed $value, array $casts, array $references): string
    {
        if ($value === self::HIDDEN_VALUE) {
            return 'تم التغيير';
        }

        if ($value === null || $value === '') {
            return '—';
        }

        if (isset(self::REFERENCES[$attribute]) && is_scalar($value)) {
            return $references[$attribute][$value] ?? '#'.$value;
        }

        $cast = $casts[$attribute] ?? null;

        if ($cast && enum_exists($cast) && is_subclass_of($cast, BackedEnum::class)) {
            $case = $cast::tryFrom($value);

            return $case && method_exists($case, 'label') ? $case->label() : (string) $value;
        }

        if ($cast === 'boolean' || $cast === 'bool') {
            return $value ? 'نعم' : 'لا';
        }

        return is_array($value) ? (string) json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value;
    }
}
