<?php

use App\Enums\ExamResultVisibility;
use App\Enums\ExamStatus;
use App\Enums\Semester;
use App\Enums\StudentNotificationCategory;
use App\Livewire\Admin\Platform\StudentNotifications as AdminNotifications;
use App\Livewire\Instructor\Course\Announcements;
use App\Livewire\Instructor\Course\Exams as InstructorExams;
use App\Livewire\Student\Platform\NotificationBell;
use App\Livewire\Student\Platform\Notifications as StudentNotificationsPage;
use App\Models\Announcement;
use App\Models\CourseMaterial;
use App\Models\Exam;
use App\Models\Student;
use App\Models\User;
use App\Notifications\StudentNotification;
use App\Services\Platform\ExamAttemptService;
use App\Services\StudentNotifier;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use NotificationChannels\WebPush\WebPushChannel;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->world = platformWorld();
    $this->student = $this->world['student'];
    $this->notifier = app(StudentNotifier::class);

    $this->outsider = Student::factory()->create();
    platformRegister($this->outsider, $this->world['year'], [$this->world['courses']->last()]);
});

function platformExam(array $attributes = []): Exam
{
    $world = test()->world;

    return Exam::factory()->create([
        'course_id' => $world['course']->id,
        'year_id' => $world['year']->id,
        'semester' => Semester::FIRST,
        'instructor_id' => $world['instructor']->id,
        'questions_count' => 5,
        ...$attributes,
    ]);
}

it('notifies the course students once when materials become visible', function () {
    $materials = CourseMaterial::factory()->count(2)->create([
        'course_id' => $this->world['course']->id,
        'year_id' => $this->world['year']->id,
        'instructor_id' => $this->world['instructor']->id,
    ]);
    $hidden = CourseMaterial::factory()->unpublished()->create([
        'course_id' => $this->world['course']->id,
        'year_id' => $this->world['year']->id,
        'instructor_id' => $this->world['instructor']->id,
    ]);

    expect($this->notifier->materialsPublished([...$materials, $hidden]))->toBe(1)
        ->and($this->notifier->materialsPublished($materials->fresh()))->toBe(0);

    $notification = $this->student->notifications()->sole();
    expect($notification->type)->toBe('student.materials')
        ->and($notification->data['body'])->toContain('تم رفع 2 ملفات')
        ->and($this->outsider->notifications()->count())->toBe(0);
});

it('announces a published exam once and only to its course', function () {
    seedQuestionBank($this->world['course'], 10);
    $exam = platformExam(['status' => ExamStatus::DRAFT, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHours(2)]);

    Livewire::actingAs($this->world['instructor'], 'instructor')
        ->test(InstructorExams::class, ['course' => $this->world['course']->id])
        ->call('togglePublish', $exam->id)
        ->call('togglePublish', $exam->id)
        ->call('togglePublish', $exam->id);

    expect($this->student->notifications()->where('type', 'student.exams')->count())->toBe(1)
        ->and($this->outsider->notifications()->count())->toBe(0)
        ->and($exam->fresh()->publish_notified_at)->not->toBeNull();
});

it('sends start reminders, closing reminders to absentees, and after-close results', function () {
    seedQuestionBank($this->world['course'], 10);
    $classmate = Student::factory()->create();
    platformRegister($classmate, $this->world['year'], [$this->world['course']]);

    $soon = platformExam(['starts_at' => now()->addMinutes(20), 'ends_at' => now()->addHours(3)]);
    $closing = platformExam(['starts_at' => now()->subHours(3), 'ends_at' => now()->addMinutes(40)]);
    app(ExamAttemptService::class)->start($closing, $classmate, 'device');
    $finished = platformExam(['starts_at' => now()->subHours(3), 'ends_at' => now()->subMinutes(5), 'result_visibility' => ExamResultVisibility::AFTER_CLOSE]);
    $this->travelTo(now()->subHours(2));
    app(ExamAttemptService::class)->submit(app(ExamAttemptService::class)->start($finished, $this->student, 'device'));
    $this->travelBack();

    expect($this->notifier->sendScheduledExamNotifications())->toBe(['start' => 2, 'closing' => 1, 'results' => 1])
        ->and($this->notifier->sendScheduledExamNotifications())->toBe(['start' => 0, 'closing' => 0, 'results' => 0]);

    $titles = $this->student->notifications()->get()->pluck('data.title');
    expect($titles)->toContain('الامتحان يبدأ قريبًا: '.$soon->title)
        ->toContain('لم تدخل امتحان '.$closing->title.' بعد')
        ->toContain('ظهرت نتيجة '.$finished->title)
        ->and($classmate->notifications()->get()->pluck('data.title'))->not->toContain('لم تدخل امتحان '.$closing->title.' بعد');

    $this->artisan('notifications:exams')->assertSuccessful();
});

it('notifies exam takers once when results are released by hand', function () {
    seedQuestionBank($this->world['course'], 10);
    $exam = platformExam(['result_visibility' => ExamResultVisibility::MANUAL]);
    app(ExamAttemptService::class)->submit(app(ExamAttemptService::class)->start($exam, $this->student, 'device'));

    Livewire::actingAs($this->world['instructor'], 'instructor')
        ->test(\App\Livewire\Instructor\Exam\Results::class, ['exam' => $exam->id])
        ->call('releaseResults')
        ->call('hideResults')
        ->call('releaseResults');

    expect($this->student->notifications()->count())->toBe(1);
});

it('pushes to subscribed devices unless the category is muted', function () {
    Notification::fake();
    $this->student->updatePushSubscription('https://push.example.test/abc', 'key', 'token', 'aes128gcm');

    $this->student->notify(new StudentNotification(StudentNotificationCategory::EXAMS, 'title', 'body'));
    Notification::assertSentTo($this->student, StudentNotification::class, fn ($notification, array $channels) => in_array(WebPushChannel::class, $channels, true));

    $this->student->forceFill(['notification_preferences' => ['muted' => ['exams']]])->save();
    $this->outsider->notify(new StudentNotification(StudentNotificationCategory::EXAMS, 'title', 'body'));
    $this->student->fresh()->notify(new StudentNotification(StudentNotificationCategory::EXAMS, 'muted', 'body'));

    Notification::assertSentTo($this->student, StudentNotification::class, fn ($notification, array $channels) => $notification->title === 'muted' && $channels === ['database']);
    Notification::assertSentTo($this->outsider, StudentNotification::class, fn ($notification, array $channels) => $channels === ['database']);
});

it('builds a push payload that opens the notification', function () {
    $notification = new StudentNotification(StudentNotificationCategory::EXAMS, 'عنوان', 'نص', route('student.exams.index'));
    $notification->id = 'abc-123';

    $payload = $notification->toWebPush($this->student, $notification)->toArray();

    expect($payload)->toMatchArray(['title' => 'عنوان', 'body' => 'نص', 'dir' => 'rtl'])
        ->and($payload['data']['url'])->toBe(route('student.notifications.open', 'abc-123'));
});

it('lets the student read, open, filter and manage notifications', function () {
    $this->notifier->send($this->student, new StudentNotification(StudentNotificationCategory::EXAMS, 'كويز الأسبوع', 'نص', route('student.exams.index')));
    $this->notifier->send($this->student, new StudentNotification(StudentNotificationCategory::FINANCE, 'رسوم', 'نص'));
    $this->notifier->send($this->outsider, new StudentNotification(StudentNotificationCategory::FINANCE, 'سري', 'نص'));
    $this->actingAs($this->student, 'student');

    Livewire::test(NotificationBell::class)->assertSee('كويز الأسبوع')->assertSee('رسوم')->assertDontSee('سري')->assertSeeHtml('pf-bell__count');

    $examNotification = $this->student->notifications()->where('type', 'student.exams')->sole();
    $this->get(route('student.notifications.open', $examNotification->id))->assertRedirect(route('student.exams.index'));
    expect($examNotification->fresh()->read_at)->not->toBeNull();

    $foreign = $this->outsider->notifications()->sole();
    $this->get(route('student.notifications.open', $foreign->id))->assertRedirect(route('student.notifications'));
    expect($foreign->fresh()->read_at)->toBeNull();

    Livewire::test(StudentNotificationsPage::class)
        ->set('category', 'finance')
        ->assertSee('رسوم')
        ->assertDontSee('كويز الأسبوع')
        ->call('togglePush', 'finance')
        ->call('markAllRead');

    expect($this->student->fresh()->wantsPushFor(StudentNotificationCategory::FINANCE))->toBeFalse()
        ->and($this->student->unreadNotifications()->count())->toBe(0);

    $this->get(route('student.notifications'))->assertSuccessful()->assertSee('إعدادات الإشعارات');
});

it('stores and removes push subscriptions, and unlinks the device on logout', function () {
    $this->actingAs($this->student, 'student');
    $endpoint = 'https://fcm.googleapis.com/fcm/send/abc';

    $this->postJson(route('student.push-subscriptions.store'), ['endpoint' => 'http://insecure.test', 'keys' => ['p256dh' => 'k', 'auth' => 'a']])->assertUnprocessable();
    $this->postJson(route('student.push-subscriptions.store'), ['endpoint' => $endpoint, 'keys' => ['p256dh' => 'k', 'auth' => 'a']])->assertOk();
    expect($this->student->pushSubscriptions()->count())->toBe(1);

    $this->post(route('student.logout'));
    expect($this->student->pushSubscriptions()->count())->toBe(0);

    $this->actingAs($this->student, 'student');
    $this->postJson(route('student.push-subscriptions.store'), ['endpoint' => $endpoint, 'keys' => ['p256dh' => 'k', 'auth' => 'a']])->assertOk();
    $this->deleteJson(route('student.push-subscriptions.destroy'), ['endpoint' => $endpoint])->assertOk();
    expect($this->student->pushSubscriptions()->count())->toBe(0);
});

it('lets the instructor announce to the course students only', function () {
    Livewire::actingAs($this->world['instructor'], 'instructor')
        ->test(Announcements::class, ['course' => $this->world['course']->id])
        ->call('send')
        ->assertHasErrors(['title', 'body'])
        ->set('title', 'تأجيل المحاضرة')
        ->set('body', 'محاضرة الأحد اتأجلت للثلاثاء')
        ->call('send')
        ->assertHasNoErrors()
        ->assertSee('تأجيل المحاضرة');

    expect(Announcement::sole()->recipients_count)->toBe(1)
        ->and($this->student->notifications()->sole()->data['title'])->toBe($this->world['course']->name.': تأجيل المحاضرة')
        ->and($this->outsider->notifications()->count())->toBe(0);
});

it('lets permitted admins broadcast to filtered students', function () {
    $this->actingAs(User::factory()->create())->get(route('platform.student-notifications'))->assertForbidden();

    $viewer = grantWithDerivedPermissions(User::factory()->create(), ['student_notifications.view']);
    Livewire::actingAs($viewer)->test(AdminNotifications::class)->set('title', 'x')->set('body', 'y')->call('send')->assertForbidden();

    $admin = grantWithDerivedPermissions(User::factory()->create(), ['student_notifications.view', 'student_notifications.send']);

    Livewire::actingAs($admin)
        ->test(AdminNotifications::class)
        ->set('audience', 'codes')
        ->set('codes', $this->student->username.', NOPE')
        ->assertSee('سيصل الإشعار إلى')
        ->set('title', 'إعلان مهم')
        ->set('body', 'بدء جدول الامتحانات')
        ->set('url', 'https://evil.example.com')
        ->call('send')
        ->assertHasErrors('url')
        ->set('url', route('student.exam-schedule'))
        ->call('send')
        ->assertHasNoErrors();

    expect($this->student->notifications()->sole()->data)->toMatchArray(['title' => 'إعلان مهم', 'url' => route('student.exam-schedule')])
        ->and($this->outsider->notifications()->count())->toBe(0)
        ->and(Announcement::sole()->audience_label)->toBe('2 كود طالب');

    $this->actingAs($admin)->get(route('platform.student-notifications'))->assertSuccessful()->assertSee('إعلان مهم');
});

it('tells students about money added to their wallet', function () {
    app(WalletService::class)->deposit($this->student, 150, $this->world['year']->id, Semester::FIRST, 'استرداد رسوم مادة');

    expect($this->student->notifications()->sole()->data)->toMatchArray([
        'category' => 'finance',
        'title' => 'تمت إضافة 150 جنيه إلى محفظتك',
        'body' => 'استرداد رسوم مادة',
    ]);
});
