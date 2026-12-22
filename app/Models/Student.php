<?php

namespace App\Models;

use App\Enums\Semester;
use App\Enums\Student\ApplicationCategory;
use App\Enums\Student\StudentStatus;
use App\Enums\Student\StudyStatus;
use App\Enums\StudentNotificationCategory;
use App\Traits\LogsStudentActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use NotificationChannels\WebPush\HasPushSubscriptions;

class Student extends Authenticatable
{
    use HasFactory, HasPushSubscriptions, LogsStudentActivity, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'image',
        'religion',
        'birth_date',
        'certificate_type_id',
        'graduation_date',
        'seat_number',
        'score',
        'application_category',
        'country_id',
        'city_id',
        'address',
        'nationality_id',
        'is_foreign',
        'national_id',
        'national_id_place',
        'email',
        'phone',
        'landline_phone',
        'guardian_job',
        'guardian_phone_1',
        'guardian_phone_2',
        'gender',
        'status',
        'status_notes',
        'section_id',
        'level_id',
        'year_id',
        'semester',
        'section_number',
        'study_status',
        'username',
        'password',
        'plain_password',
        'academic_advisor_id',
        'military_education_passed',
    ];

    protected function casts(): array
    {
        return [
            'application_category' => ApplicationCategory::class,
            'status' => StudentStatus::class,
            'study_status' => StudyStatus::class,
            'notification_preferences' => 'array',
            'semester' => Semester::class,
            'password' => 'hashed',
            'is_foreign' => 'boolean',
            'military_education_passed' => 'boolean',
            'section_number' => 'integer',
        ];
    }

    protected $hidden = [
        'password',
    ];

    protected static function booted(): void
    {
        static::updating(function (Student $student) {
            if ($student->isDirty('section_number') || ! $student->movedToAnotherSectionGroup()) {
                return;
            }

            $student->section_number = null;
        });

        static::deleted(function (Student $student) {
            app(\App\Services\DiscountService::class)->revokeActiveForStudent($student, 'حذف الطالب');
        });
    }

    public function activityStudentId(): ?int
    {
        return $this->getKey();
    }

    /**
     * Every recorded change to this student and to the student's records.
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(StudentActivity::class);
    }

    public function year()
    {
        return $this->belongsTo(Year::class);
    }

    public function scores()
    {
        return $this->hasMany(StudentScore::class);
    }

    /**
     * The next free code for the department this year: prefix + two-digit year + serial.
     * Deleted students are counted too, as their codes stay taken. Callers creating a
     * student must hold the department's "student-code:{PREFIX}" lock until it is saved.
     */
    public static function generateStudentCode(string $prefix): string
    {
        $prefix = strtoupper($prefix);
        $year = date('y');
        $codePrefix = $prefix.$year;

        $lastCode = self::withTrashed()
            ->where('username', 'like', $codePrefix.'%')
            ->orderByRaw('LENGTH(username) DESC')
            ->orderByDesc('username')
            ->value('username');

        $lastNumber = $lastCode !== null && ctype_digit($serial = substr($lastCode, strlen($codePrefix))) ? (int) $serial : 0;

        return $codePrefix.str_pad((string) ($lastNumber + 1), 4, '0', STR_PAD_LEFT);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function level()
    {
        return $this->belongsTo(Level::class);
    }

    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function nationality()
    {
        return $this->belongsTo(Nationality::class);
    }

    public function certificateType()
    {
        return $this->belongsTo(CertificateType::class);
    }

    public function academicAdvisor(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AcademicAdvisor::class);
    }

    public function chatConversation(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ChatConversation::class);
    }

    public function warnings()
    {
        return $this->hasMany(StudentWarning::class);
    }

    /**
     * Current students: مقيد، عذر، وقف قيد, or no status recorded — not withdrawn, dismissed or graduated.
     */
    public function scopeActive(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where(fn (\Illuminate\Database\Eloquent\Builder $status) => $status
            ->whereNull('status')
            ->orWhereIn('status', [StudentStatus::REGISTERED->value, StudentStatus::EXCUSED->value, StudentStatus::SUSPENDED->value]));
    }

    public function termNotes(): HasMany
    {
        return $this->hasMany(StudentTermNote::class);
    }

    public function excuses(): HasMany
    {
        return $this->hasMany(StudentExcuse::class);
    }

    public function examAttempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function termRecords(): HasMany
    {
        return $this->hasMany(StudentTermRecord::class);
    }

    public function militaryEducationEnrollments(): HasMany
    {
        return $this->hasMany(MilitaryEducationEnrollment::class);
    }

    public function hasPassedMilitaryEducation(): bool
    {
        return $this->military_education_passed || $this->militaryEducationEnrollments()->where('status', 'passed')->exists();
    }

    public function lastMilitaryEducationEnrollment()
    {
        return $this->militaryEducationEnrollments()->latest()->first();
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /**
     * Section numbers are scoped per department/level, so a level change or a
     * move to a شعبة in another department invalidates the current number.
     */
    public function movedToAnotherSectionGroup(): bool
    {
        if ($this->getOriginal('section_number') === null) {
            return false;
        }

        if ($this->isDirty('level_id')) {
            return true;
        }

        if (! $this->isDirty('section_id')) {
            return false;
        }

        $departmentIds = Section::query()
            ->whereKey(array_filter([$this->getOriginal('section_id'), $this->section_id]))
            ->pluck('department_id', 'id');

        return $departmentIds->get($this->getOriginal('section_id')) !== $departmentIds->get($this->section_id);
    }

    public function departmentId(): ?int
    {
        return $this->section?->department_id;
    }

    public function examCommitteeMemberships(): HasMany
    {
        return $this->hasMany(ExamCommitteeStudent::class);
    }

    /**
     * The student's exam committee seat in the current term — what seat cards print
     * and what result uploads are checked against.
     */
    public function currentExamSeat(bool $publishedOnly = false): ?ExamCommitteeStudent
    {
        $year = Year::current();

        return $this->examCommitteeMemberships()
            ->forTerm($year, $year?->getCurrentSemester(), $publishedOnly)
            ->with('committee')
            ->first();
    }

    public function feeTickets(): HasMany
    {
        return $this->hasMany(StudentFeeTicket::class);
    }

    public function transferEquivalencies(): HasMany
    {
        return $this->hasMany(TransferEquivalency::class);
    }

    public function transferRequests(): HasMany
    {
        return $this->hasMany(StudentTransferRequest::class);
    }

    public function discounts(): HasMany
    {
        return $this->hasMany(StudentDiscount::class);
    }

    public function enlistment(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(StudentEnlistment::class);
    }

    public function wallet(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(StudentWallet::class);
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    /**
     * Dismissed and graduated students keep read-only portal access:
     * dashboard and status statement only, no actions.
     */
    /**
     * Whether push notifications of the category are enabled (all are, unless muted).
     */
    public function wantsPushFor(StudentNotificationCategory $category): bool
    {
        return ! in_array($category->value, $this->notification_preferences['muted'] ?? [], true);
    }

    public function isPortalReadOnly(): bool
    {
        return in_array($this->status, [StudentStatus::DISMISSED, StudentStatus::GRADUATED, StudentStatus::WITHDRAWN], true);
    }

    /**
     * Whether the student's level lets them change their own profile photo.
     */
    public function canChangePhoto(): bool
    {
        return ! $this->isPortalReadOnly() && (bool) $this->level?->students_can_change_photo;
    }
}
