<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Enums\Semester;
use App\Exceptions\InsufficientWalletBalanceException;
use App\Models\Course;
use App\Models\CourseRegistrationSetting;
use App\Models\Grade;
use App\Models\Registration;
use App\Models\RegistrationCourse;
use App\Models\RegistrationHourLimit;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Year;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CourseRegistrationService
{
    public const APPROVED_LOCK_MESSAGE = 'تم قبول تسجيلك، ولا يمكن إضافة أو حذف أو تعديل أي مادة. للتعديل تواصل مع المرشد الأكاديمي أو شئون الطلاب.';

    public function __construct(
        protected CourseEligibilityService $eligibilityService,
        protected RegistrationBillingService $billingService,
        protected StudentSectionDistributionService $sectionDistribution
    ) {}

    /**
     * @param  array<int>  $courseIds
     * @return array{success: bool, message: string, rejected_course_ids: array<int>}
     */
    public function save(
        Student $student,
        Year $year,
        Semester $semester,
        array $courseIds
    ): array {
        if (! in_array($semester, [Semester::FIRST, Semester::SECOND], true)) {
            return [
                'success' => false,
                'message' => 'لا يوجد تسجيل مواد في الترم الصيفي.',
                'rejected_course_ids' => $courseIds,
            ];
        }

        if (empty($courseIds)) {
            return [
                'success' => false,
                'message' => 'يرجى اختيار مادة واحدة على الأقل.',
                'rejected_course_ids' => [],
            ];
        }

        $feeGate = $this->billingService->checkFeeGate($student);

        if (! $feeGate['allowed']) {
            return [
                'success' => false,
                'message' => $feeGate['message'],
                'rejected_course_ids' => $courseIds,
            ];
        }

        $defaultGrade = Grade::pendingDefault();

        if (! $defaultGrade) {
            return [
                'success' => false,
                'message' => 'لم يتم تعيين تقييم افتراضي (Pending) في الإعدادات.',
                'rejected_course_ids' => $courseIds,
            ];
        }

        $student->loadMissing(['level', 'department']);
        $courses = Course::query()->with('prerequisites')->whereIn('id', $courseIds)->get();

        if ($courses->count() !== count(array_unique($courseIds))) {
            return [
                'success' => false,
                'message' => 'بعض المواد المختارة غير موجودة.',
                'rejected_course_ids' => $courseIds,
            ];
        }

        $registration = Registration::query()->firstOrCreate(
            [
                'student_id' => $student->id,
                'year_id' => $year->id,
                'semester' => $semester->value,
            ]
        );

        if ($registration->wasRecentlyCreated) {
            if (auth('student')->check()) {
                $registration->status = RegistrationStatus::PENDING;
            } else {
                $registration->status = RegistrationStatus::APPROVED;
                if (auth('advisor')->check()) {
                    $registration->created_by_advisor_id = auth('advisor')->id();
                    $registration->approved_by_advisor_id = auth('advisor')->id();
                } elseif (auth('web')->check()) {
                    $registration->created_by_user_id = auth('web')->id();
                    $registration->approved_by_user_id = auth('web')->id();
                }
            }
            $registration->save();
        } elseif (auth('student')->check() && $registration->status === RegistrationStatus::APPROVED) {
            return [
                'success' => false,
                'message' => self::APPROVED_LOCK_MESSAGE,
                'rejected_course_ids' => $courseIds,
            ];
        } elseif (auth('student')->check() && $registration->status !== RegistrationStatus::PENDING) {
            // A rejected registration the student fills again goes back for review; the
            // charge already taken stays put, so approval only settles the difference.
            $registration->forceFill([
                'status' => RegistrationStatus::PENDING,
                'rejection_reason' => null,
            ])->save();
        }

        $attempts = $this->eligibilityService->getStudentAttempts($student);
        $buckets = $this->eligibilityService->getBuckets($student, $year, $semester, $registration);
        $registeredCourseIds = $registration->courses()->pluck('course_id');

        $validCourseIds = [];
        $rejectedCourseIds = [];
        $errors = [];

        foreach ($courses as $course) {
            $validationError = $this->validateCourse(
                $course,
                $student,
                $semester,
                $registration,
                $attempts,
                $buckets,
                $registeredCourseIds,
            );

            if ($validationError !== null) {
                $rejectedCourseIds[] = $course->id;
                $errors[] = "{$course->name}: {$validationError}";

                continue;
            }

            $validCourseIds[] = $course->id;
        }

        $optionalValidation = $this->validateOptionalLimit(
            $student,
            $semester,
            $registration,
            $courses->whereIn('id', $validCourseIds)
        );

        if ($optionalValidation['rejected']->isNotEmpty()) {
            foreach ($optionalValidation['rejected'] as $course) {
                $rejectedCourseIds[] = $course->id;
                if (! in_array($optionalValidation['message'], $errors, true)) {
                    $errors[] = $optionalValidation['message'];
                }
            }

            $validCourseIds = array_values(array_diff(
                $validCourseIds,
                $optionalValidation['rejected']->pluck('id')->all()
            ));
        }

        $hourValidation = $this->validateHourLimit(
            $student,
            $semester,
            $registration,
            $courses->whereIn('id', $validCourseIds)
        );

        if ($hourValidation['rejected']->isNotEmpty()) {
            $rejectedCourseIds = array_merge($rejectedCourseIds, $hourValidation['rejected']->pluck('id')->all());
            $errors[] = $hourValidation['message'];

            $validCourseIds = array_values(array_diff(
                $validCourseIds,
                $hourValidation['rejected']->pluck('id')->all()
            ));
        }

        if (empty($validCourseIds)) {
            return [
                'success' => false,
                'message' => implode(' ', $errors) ?: 'لم يتم قبول أي مادة.',
                'rejected_course_ids' => array_values(array_unique($rejectedCourseIds)),
            ];
        }

        $performedBy = $this->resolvePerformedBy();
        $settlement = ['success' => true, 'message' => '', 'delta' => 0.0];

        try {
            DB::transaction(function () use ($registration, $validCourseIds, $defaultGrade, $performedBy, &$settlement) {
                foreach ($validCourseIds as $courseId) {
                    RegistrationCourse::query()->firstOrCreate(
                        [
                            'registration_id' => $registration->id,
                            'course_id' => $courseId,
                        ],
                        [
                            'grade_id' => $defaultGrade->id,
                        ]
                    );
                }

                $settlement = $this->billingService->settleIfApproved($registration, $performedBy);

                if (! $settlement['success']) {
                    throw new InsufficientWalletBalanceException($settlement['message']);
                }
            });
        } catch (InsufficientWalletBalanceException $exception) {
            return [
                'success' => false,
                'message' => $exception->getMessage(),
                'rejected_course_ids' => $courseIds,
            ];
        }

        $this->sectionDistribution->assign($student);

        $savedCount = count($validCourseIds);
        $message = "تم حفظ تسجيل {$savedCount} مادة بنجاح.";

        if ($settlement['message'] !== '') {
            $message .= ' '.$settlement['message'];
        }

        if (! empty($errors)) {
            $message .= ' '.implode(' ', $errors);
        }

        return [
            'success' => true,
            'message' => $message,
            'rejected_course_ids' => array_values(array_unique($rejectedCourseIds)),
        ];
    }

    /**
     * Delete the student's whole registration of a term and put everything back as it was
     * before it: every amount it took from the wallet (hours and ministerial fee) goes
     * back, and its courses are removed. A registration with recorded results, or whose
     * courses a later registration builds on, is kept.
     *
     * @return array{success: bool, message: string}
     */
    public function deleteRegistration(Registration $registration, ?Model $performedBy = null): array
    {
        $registration->loadMissing(['courses.course', 'courses.registration']);
        $pendingGradeId = $this->eligibilityService->getPendingGradeId();

        if ($registration->courses->contains(fn (RegistrationCourse $enrollment) => $enrollment->grade_id !== null && $enrollment->grade_id !== $pendingGradeId)) {
            return ['success' => false, 'message' => 'لا يمكن حذف التسجيل لأن نتائج بعض مواده اترصدت بالفعل.'];
        }

        foreach ($registration->courses as $enrollment) {
            $guard = $this->eligibilityService->canDeleteRegistrationCourse($enrollment);

            if (! $guard['allowed']) {
                $blockingCourses = implode(' و ', $guard['blocking_courses']);

                return [
                    'success' => false,
                    'message' => "لا يمكن حذف التسجيل. الطالب مسجل في مادة ({$blockingCourses}) في ترم لاحق بناءً على نجاحه في مادة ({$enrollment->course?->name}).",
                ];
            }
        }

        return DB::transaction(function () use ($registration, $performedBy) {
            $refund = $this->billingService->refundAll($registration, $performedBy, 'استرداد كل رسوم التسجيل بعد حذف تسجيل الطالب');

            $registration->courses->each->delete();
            $registration->delete();

            return ['success' => true, 'message' => trim('تم حذف تسجيل الطالب بالكامل. '.$refund['message'])];
        });
    }

    /**
     * The account acting on this registration, used to attribute wallet movements.
     */
    protected function resolvePerformedBy(): ?Model
    {
        return auth('advisor')->user() ?? auth('web')->user() ?? auth('student')->user();
    }

    /**
     * @param  array{
     *     retake: Collection,
     *     improvement: Collection,
     *     due: Collection
     * }  $buckets
     * @param  Collection<int, int>  $registeredCourseIds  courses already in the registration
     */
    protected function validateCourse(
        Course $course,
        Student $student,
        Semester $semester,
        Registration $registration,
        Collection $attempts,
        array $buckets,
        Collection $registeredCourseIds,
    ): ?string {
        if (! $course->is_active) {
            return 'المادة غير مفعّلة.';
        }

        if ($registeredCourseIds->contains($course->id)) {
            return 'المادة مسجّلة بالفعل في هذا الترم.';
        }

        $retakeIds = $buckets['retake']->pluck('id');
        $improvementIds = $buckets['improvement']->pluck('id');
        $dueIds = $buckets['due']->pluck('id');

        if ($retakeIds->contains($course->id)) {
            return null;
        }

        if ($improvementIds->contains($course->id)) {
            if (! $this->eligibilityService->isImprovementBucket($course, $attempts)) {
                return 'المادة غير مؤهّلة للتحسين.';
            }

            return null;
        }

        if ($dueIds->contains($course->id)) {
            if (! $this->eligibilityService->isDueBucket($course, $student, $semester, $attempts)) {
                return 'المادة غير مؤهّلة للتسجيل (متطلبات سابقة أو منهج).';
            }

            return null;
        }

        return 'المادة غير مؤهّلة للتسجيل.';
    }

    /**
     * @param  Collection<int, Course>  $newCourses
     * @return array{accepted: Collection<int, Course>, rejected: Collection<int, Course>, message: string}
     */
    protected function validateOptionalLimit(
        Student $student,
        Semester $semester,
        Registration $registration,
        Collection $newCourses
    ): array {
        $maxOptional = CourseRegistrationSetting::query()
            ->where('level_id', $student->level_id)
            ->where('term_type', $semester->value)
            ->value('max_optional_courses');

        if ($maxOptional === null) {
            return [
                'accepted' => $newCourses,
                'rejected' => collect(),
                'message' => '',
            ];
        }

        $existingOptionalCount = RegistrationCourse::query()
            ->where('registration_id', $registration->id)
            ->whereHas('course', fn ($query) => $query->where('is_selected', true))
            ->count();

        $optionalNewCourses = $newCourses->filter(fn (Course $course) => $course->is_selected)->values();
        $requiredNewCourses = $newCourses->filter(fn (Course $course) => ! $course->is_selected)->values();

        $remainingSlots = max(0, $maxOptional - $existingOptionalCount);
        $acceptedOptional = $optionalNewCourses->take($remainingSlots);
        $rejectedOptional = $optionalNewCourses->slice($remainingSlots)->values();

        $message = $rejectedOptional->isNotEmpty()
            ? "تم الوصول للحد الأقصى من المواد الاختيارية لهذا الترم ({$maxOptional})."
            : '';

        return [
            'accepted' => $requiredNewCourses->merge($acceptedOptional),
            'rejected' => $rejectedOptional,
            'message' => $message,
        ];
    }

    /**
     * Accepts the new courses (required before optional, in order) while the term stays
     * within the student's hour limit; the rest are rejected.
     *
     * @param  Collection<int, Course>  $newCourses
     * @return array{accepted: Collection<int, Course>, rejected: Collection<int, Course>, message: string}
     */
    protected function validateHourLimit(
        Student $student,
        Semester $semester,
        Registration $registration,
        Collection $newCourses
    ): array {
        $maxHours = $this->getMaxHours($student, $semester);

        if ($maxHours === null) {
            return ['accepted' => $newCourses, 'rejected' => collect(), 'message' => ''];
        }

        $hours = $this->registeredHours($registration);
        $accepted = collect();
        $rejected = collect();

        $ordered = $newCourses->filter(fn (Course $course) => ! $course->is_selected)
            ->merge($newCourses->filter(fn (Course $course) => $course->is_selected))
            ->values();

        foreach ($ordered as $course) {
            if ($hours + (int) $course->hours > $maxHours) {
                $rejected->push($course);

                continue;
            }

            $hours += (int) $course->hours;
            $accepted->push($course);
        }

        return [
            'accepted' => $accepted,
            'rejected' => $rejected,
            'message' => $rejected->isNotEmpty()
                ? "تم تجاوز الحد الأقصى للساعات في الترم ({$maxHours} ساعة): ".$rejected->pluck('name')->implode('، ').'.'
                : '',
        ];
    }

    /**
     * The most hours the student may register in the term: the specialization and level limit,
     * capped by the warned-student limit while the student has an active academic warning.
     * Null when no limit applies.
     */
    public function getMaxHours(Student $student, Semester $semester): ?int
    {
        $student->loadMissing('department');

        $limit = $student->level_id && $student->department?->specialization_id
            ? RegistrationHourLimit::query()
                ->where('specialization_id', $student->department->specialization_id)
                ->where('level_id', $student->level_id)
                ->where('semester', $semester->value)
                ->value('max_hours')
            : null;

        $warnedLimit = Setting::warnedMaxHours();

        if ($warnedLimit !== null && $student->warnings()->academic()->where('is_active', true)->exists()) {
            return $limit === null ? $warnedLimit : min((int) $limit, $warnedLimit);
        }

        return $limit === null ? null : (int) $limit;
    }

    /**
     * Hours already registered in the registration.
     */
    public function registeredHours(?Registration $registration): int
    {
        if ($registration === null) {
            return 0;
        }

        return (int) $registration->courses()
            ->with('course:id,hours')
            ->get()
            ->sum(fn (RegistrationCourse $registrationCourse) => (int) $registrationCourse->course?->hours);
    }

    public function getMaxOptionalCourses(Student $student, Semester $semester): ?int
    {
        if (! $student->level_id) {
            return null;
        }

        return CourseRegistrationSetting::query()
            ->where('level_id', $student->level_id)
            ->where('term_type', $semester->value)
            ->value('max_optional_courses');
    }

    public function countSelectedOptional(
        Registration $registration,
        array $selectedCourseIds,
        Collection $allSelectedCourses
    ): int {
        $existingOptionalCount = RegistrationCourse::query()
            ->where('registration_id', $registration->id)
            ->whereHas('course', fn ($query) => $query->where('is_selected', true))
            ->pluck('course_id');

        $newOptionalIds = $allSelectedCourses
            ->filter(fn (Course $course) => $course->is_selected)
            ->pluck('id');

        return $existingOptionalCount
            ->merge($newOptionalIds)
            ->unique()
            ->count();
    }
}
