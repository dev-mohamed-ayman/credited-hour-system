<?php

namespace App\Services;

use App\Enums\ExamAttemptStatus;
use App\Enums\ExamResultVisibility;
use App\Enums\ExamStatus;
use App\Enums\RegistrationStatus;
use App\Enums\Semester;
use App\Enums\StudentNotificationCategory as Category;
use App\Models\Announcement;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\Exam;
use App\Models\Student;
use App\Models\StudentDiscount;
use App\Models\StudentExcuse;
use App\Models\StudentFeeTicket;
use App\Models\StudentTransferRequest;
use App\Models\StudentWarning;
use App\Models\Year;
use App\Notifications\StudentNotification;
use App\Services\Platform\CourseAccessService;
use App\Support\AcademicTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Single entry point for everything the system tells a student: it picks the
 * recipients, words the message and guards against sending the same news twice.
 */
class StudentNotifier
{
    public const START_REMINDER_MINUTES = 30;

    public const CLOSING_REMINDER_MINUTES = 60;

    public function __construct(private CourseAccessService $access) {}

    /**
     * @param  Builder<Student>|Collection<int, Student>|Student  $students
     */
    public function send(Builder|Collection|Student $students, StudentNotification $notification): int
    {
        if ($students instanceof Student) {
            $students->notify($notification);

            return 1;
        }

        if ($students instanceof Collection) {
            Notification::send($students->loadMissing('pushSubscriptions'), $notification);

            return $students->count();
        }

        $sent = 0;

        $students->with('pushSubscriptions')->chunkById(500, function ($chunk) use ($notification, &$sent) {
            Notification::send($chunk, $notification);
            $sent += $chunk->count();
        });

        return $sent;
    }

    /**
     * Tell the course's students about newly visible files (one message per upload batch).
     *
     * @param  iterable<CourseMaterial>  $materials
     */
    public function materialsPublished(iterable $materials): int
    {
        $fresh = collect($materials)->filter(fn (CourseMaterial $material) => $material->is_published && $material->notified_at === null);

        if ($fresh->isEmpty()) {
            return 0;
        }

        /** @var CourseMaterial $first */
        $first = $fresh->first();
        $course = Course::find($first->course_id);
        CourseMaterial::query()->whereKey($fresh->pluck('id')->all())->update(['notified_at' => now()]);

        if ($course === null) {
            return 0;
        }

        $body = $fresh->count() === 1
            ? $first->title
            : 'تم رفع '.$fresh->count().' ملفات: '.$fresh->pluck('title')->take(3)->implode('، ').($fresh->count() > 3 ? '…' : '');

        return $this->send(
            $this->access->courseStudents($course->id, new AcademicTerm($first->year_id, $first->semester)),
            new StudentNotification(Category::MATERIALS, 'محتوى جديد في '.$course->name, $body, route('student.courses.show', $course->id), 'materials-'.$course->id),
        );
    }

    public function examPublished(Exam $exam): int
    {
        if ($exam->status !== ExamStatus::PUBLISHED || $exam->publish_notified_at !== null || $exam->hasEnded()) {
            return 0;
        }

        $exam->forceFill(['publish_notified_at' => now()])->save();
        $exam->loadMissing('course:id,name');

        return $this->send(
            $this->access->courseStudents($exam->course_id, new AcademicTerm($exam->year_id, $exam->semester)),
            new StudentNotification(
                Category::EXAMS,
                'امتحان جديد: '.$exam->title,
                ($exam->course?->name ?? '').' — يبدأ '.arDate($exam->starts_at, 'l j F g:i A').'، ومدته '.$exam->duration_minutes.' دقيقة.',
                route('student.exams.take', $exam->id),
                'exam-'.$exam->id,
            ),
        );
    }

    /**
     * Results the instructor released by hand. Sent once, even if results are hidden and released again.
     */
    public function examResultsReleased(Exam $exam): int
    {
        if ($exam->results_notified_at !== null) {
            return 0;
        }

        $exam->forceFill(['results_notified_at' => now()])->save();

        return $this->send($this->examTakers($exam), $this->resultsMessage($exam));
    }

    /**
     * Time-based exam notifications (scheduled every few minutes).
     *
     * @return array{start: int, closing: int, results: int}
     */
    public function sendScheduledExamNotifications(): array
    {
        $sent = ['start' => 0, 'closing' => 0, 'results' => 0];
        $published = fn () => Exam::query()->with('course:id,name')->where('status', ExamStatus::PUBLISHED->value);

        foreach ($published()->whereNull('start_reminder_sent_at')->whereBetween('starts_at', [now(), now()->addMinutes(self::START_REMINDER_MINUTES)])->get() as $exam) {
            $exam->forceFill(['start_reminder_sent_at' => now()])->save();
            $sent['start'] += $this->send(
                $this->access->courseStudents($exam->course_id, new AcademicTerm($exam->year_id, $exam->semester)),
                new StudentNotification(Category::EXAMS, 'الامتحان يبدأ قريبًا: '.$exam->title, ($exam->course?->name ?? '').' — يبدأ الساعة '.arDate($exam->starts_at, 'g:i A').'. جهّز نفسك واتأكد من الإنترنت.', route('student.exams.take', $exam->id), 'exam-'.$exam->id),
            );
        }

        $closing = $published()
            ->whereNull('closing_reminder_sent_at')
            ->where('starts_at', '<=', now())
            ->whereBetween('ends_at', [now(), now()->addMinutes(self::CLOSING_REMINDER_MINUTES)])
            ->get()
            ->filter(fn (Exam $exam) => $exam->starts_at->diffInMinutes($exam->ends_at) > self::CLOSING_REMINDER_MINUTES * 2);

        foreach ($closing as $exam) {
            $exam->forceFill(['closing_reminder_sent_at' => now()])->save();
            $sent['closing'] += $this->send(
                $this->access->courseStudents($exam->course_id, new AcademicTerm($exam->year_id, $exam->semester))
                    ->whereDoesntHave('examAttempts', fn ($attempt) => $attempt->where('exam_id', $exam->id)),
                new StudentNotification(Category::EXAMS, 'لم تدخل امتحان '.$exam->title.' بعد', 'الامتحان يُغلق الساعة '.arDate($exam->ends_at, 'g:i A').'. ادخل الآن قبل انتهاء الموعد.', route('student.exams.take', $exam->id), 'exam-'.$exam->id),
            );
        }

        $afterClose = $published()
            ->whereNull('results_notified_at')
            ->where('result_visibility', ExamResultVisibility::AFTER_CLOSE->value)
            ->whereBetween('ends_at', [now()->subDay(), now()])
            ->get();

        foreach ($afterClose as $exam) {
            $exam->forceFill(['results_notified_at' => now()])->save();
            $sent['results'] += $this->send($this->examTakers($exam), $this->resultsMessage($exam));
        }

        return $sent;
    }

    /**
     * Record an announcement and deliver it.
     *
     * @param  Builder<Student>  $recipients
     * @param  array<string, mixed>  $audience
     */
    public function announce(Model $sender, Builder $recipients, string $audienceLabel, string $title, string $body, ?string $url = null, ?Course $course = null, ?AcademicTerm $term = null, array $audience = []): Announcement
    {
        $announcement = Announcement::create([
            'sender_type' => $sender->getMorphClass(),
            'sender_id' => $sender->getKey(),
            'course_id' => $course?->id,
            'year_id' => $term?->yearId,
            'semester' => $term?->semester->value,
            'audience' => $audience ?: null,
            'audience_label' => $audienceLabel,
            'title' => $title,
            'body' => $body,
            'url' => $url,
        ]);

        $heading = $course !== null ? $course->name.': '.$title : $title;

        $announcement->update([
            'recipients_count' => $this->send($recipients, new StudentNotification(Category::ANNOUNCEMENTS, $heading, $body, $url ?: route('student.notifications'), 'announcement-'.$announcement->id)),
        ]);

        return $announcement;
    }

    public function officialResultsPublished(Year $year, Semester $semester): int
    {
        $students = Student::query()->whereHas('registrations', fn ($registration) => $registration
            ->where('year_id', $year->id)
            ->where('semester', $semester->value)
            ->where('status', RegistrationStatus::APPROVED->value));

        return $this->send($students, new StudentNotification(
            Category::RESULTS,
            'تم إعلان نتيجة '.$semester->label(),
            'نتيجة '.$semester->label().' '.$year->name.' متاحة الآن في بيان الحالة.',
            route('student.status-statement'),
            'results-'.$year->id.'-'.$semester->value,
        ));
    }

    public function warningIssued(StudentWarning $warning): void
    {
        $this->send($warning->student, new StudentNotification(
            Category::AFFAIRS,
            'تنبيه من شؤون الطلاب ('.$warning->type->label().')',
            $warning->reason,
            route('student.dashboard'),
        ));
    }

    public function excuseRecorded(StudentExcuse $excuse): void
    {
        $this->send($excuse->student, new StudentNotification(
            Category::AFFAIRS,
            'تم تسجيل '.$excuse->type->label(),
            'تم قبول '.$excuse->type->label().' لك في '.$excuse->semester->label().'.',
            route('student.status-statement'),
        ));
    }

    public function transferApproved(StudentTransferRequest $request): void
    {
        $this->send($request->student, new StudentNotification(
            Category::AFFAIRS,
            'تم اعتماد تحويلك',
            'تم اعتماد طلب التحويل الخاص بك. راجع بياناتك الجديدة في بيان الحالة.',
            route('student.status-statement'),
        ));
    }

    public function feeTicketIssued(StudentFeeTicket $ticket): void
    {
        $this->send($ticket->student, new StudentNotification(
            Category::FINANCE,
            'تم إصدار تذكرة رسوم',
            $ticket->fee_name.' — '.$this->money($ticket->amount).' (رقم '.$ticket->ticket_number.')',
            route('student.dashboard'),
        ));
    }

    public function discountGranted(StudentDiscount $discount): void
    {
        $this->send($discount->student, new StudentNotification(
            Category::FINANCE,
            'تمت إضافة خصم لك',
            $discount->reason ?: 'تمت إضافة خصم على مصروفاتك وسيُطبق تلقائيًا على تذاكر الرسوم.',
            route('student.dashboard'),
        ));
    }

    public function walletCredited(Student $student, float $amount, string $reason): void
    {
        $this->send($student, new StudentNotification(
            Category::FINANCE,
            'تمت إضافة '.$this->money($amount).' إلى محفظتك',
            $reason,
            route('student.dashboard'),
        ));
    }

    private function money(float|int|string $amount): string
    {
        return formatMark($amount).' جنيه';
    }

    /**
     * @return Builder<Student>
     */
    private function examTakers(Exam $exam): Builder
    {
        return Student::query()->whereHas('examAttempts', fn ($attempt) => $attempt
            ->where('exam_id', $exam->id)
            ->where('status', '!=', ExamAttemptStatus::IN_PROGRESS->value));
    }

    private function resultsMessage(Exam $exam): StudentNotification
    {
        $exam->loadMissing('course:id,name');

        return new StudentNotification(Category::EXAMS, 'ظهرت نتيجة '.$exam->title, ($exam->course?->name ?? '').' — اضغط لمعرفة درجتك.', route('student.exams.take', $exam->id), 'exam-'.$exam->id);
    }
}
