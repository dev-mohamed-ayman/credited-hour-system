<?php

use App\Http\Controllers\Admin\AcademicAdvisorController;
use App\Http\Controllers\Admin\CertificateTypeController;
use App\Http\Controllers\Admin\CityController;
use App\Http\Controllers\Admin\CountryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\LevelController;
use App\Http\Controllers\Admin\NationalityController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SpecializationController;
use App\Http\Controllers\Admin\StudentController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Staff portal (admin, advisor, instructor) — one login page, everything admin lives under /admin
Route::prefix('admin')->group(function () {

    // One login page for every staff account: an email signs in an admin, a username an advisor or instructor
    Route::middleware('guest:web,advisor,instructor')->group(function () {
        Route::get('login', \App\Livewire\Auth\Login::class)->name('login');
    });

    // Logout Route
    Route::post('logout', function () {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login');
    })->middleware('auth')->name('logout');

    // Protected Routes — All require authentication
    Route::middleware(['auth'])->group(function () {

        // Dashboard Routes
        Route::get('', [DashboardController::class, 'index'])->name('dashboard')->middleware('permission:dashboard.view');

        // Staff access map — open to every signed-in user
        Route::get('staff-access-map', \App\Http\Controllers\Admin\StaffAccessMapController::class)->name('staff-access-map');

        // Setting Routes
        Route::get('settings', [SettingController::class, 'index'])->name('setting.index')->middleware('permission:settings.view');
        Route::post('settings', [SettingController::class, 'update'])->name('setting.update')->middleware('permission:settings.edit');
        Route::get('registration-fees', \App\Livewire\Admin\RegistrationFee\Index::class)->name('registration-fees.index')->middleware('permission:registration_fees.view');
        Route::get('additional-fees', \App\Livewire\Admin\AdditionalFee\Index::class)->name('additional-fees.index')->middleware('permission:additional_fees.view');
        Route::get('fee-templates', \App\Livewire\Admin\FeeTemplate\Index::class)->name('fee-templates.index')->middleware('permission:additional_fees.view');

        // Specialization Routes
        Route::resource('specializations', SpecializationController::class)->except(['show'])->middleware('permission:specializations.view');

        // Certificate Type Routes
        Route::resource('certificate-types', CertificateTypeController::class)->except(['show'])->middleware('permission:certificate_types.view');

        // Country Routes
        Route::resource('countries', CountryController::class)->except(['show'])->middleware('permission:countries.view');

        // City Routes
        Route::resource('cities', CityController::class)->except(['show'])->middleware('permission:cities.view');

        // Nationality Routes
        Route::resource('nationalities', NationalityController::class)->except(['show'])->middleware('permission:nationalities.view');

        // Department Routes
        Route::resource('departments', DepartmentController::class)->except(['show'])->middleware('permission:departments.view');

        // Venue Routes
        Route::resource('venues', \App\Http\Controllers\Admin\VenueController::class)->except(['show'])->middleware('permission:venues.view');

        // Lecture Schedules Routes
        Route::get('lecture-schedules', \App\Livewire\Admin\LectureSchedule\Index::class)->name('lecture-schedules.index')->middleware('permission:lecture_schedules.view');
        Route::get('lecture-schedules/{course}/create', \App\Livewire\Admin\LectureSchedule\Form::class)->name('lecture-schedules.create')->middleware('permission:lecture_schedules.create');
        Route::get('lecture-schedules/{schedule}/edit', \App\Livewire\Admin\LectureSchedule\Form::class)->name('lecture-schedules.edit')->middleware('permission:lecture_schedules.edit');
        Route::get('lecture-schedules/{course}/grid', \App\Livewire\Admin\LectureSchedule\WeekGrid::class)->name('lecture-schedules.grid')->middleware('permission:lecture_schedules.view');

        // Exam Schedules Routes
        Route::get('exam-schedules', \App\Livewire\Admin\ExamSchedule\Index::class)->name('exam-schedules.index')->middleware('permission:exam_schedules.view');
        Route::get('exam-schedules/committees/create', \App\Livewire\Admin\ExamSchedule\Form::class)->name('exam-schedules.create')->middleware('permission:exam_schedules.create');
        Route::get('exam-schedules/committees/{committee}/edit', \App\Livewire\Admin\ExamSchedule\Form::class)->name('exam-schedules.edit')->middleware('permission:exam_schedules.edit');
        Route::get('exam-schedules/committees/{committee}', \App\Livewire\Admin\ExamSchedule\Manage::class)->name('exam-schedules.manage')->middleware('permission:exam_schedules.view');
        Route::get('exam-schedules/print/committee/{committee}', [\App\Http\Controllers\Admin\ExamPrintController::class, 'committeeSheet'])->name('exam-schedules.print.committee')->middleware('permission:exam_schedules.view')->middleware('throttle:prints');
        Route::get('exam-schedules/print/session/{session}', [\App\Http\Controllers\Admin\ExamPrintController::class, 'sessionSheet'])->name('exam-schedules.print.session')->middleware('permission:exam_schedules.view')->middleware('throttle:prints');
        Route::get('exam-schedules/print/student/{student}', [\App\Http\Controllers\Admin\ExamPrintController::class, 'studentSchedule'])->name('exam-schedules.print.student')->middleware('permission:students.view')->middleware('throttle:prints');

        // Level Routes
        Route::resource('levels', LevelController::class)->except(['show'])->middleware('permission:levels.view');

        // Year Routes
        Route::resource('years', \App\Http\Controllers\Admin\YearController::class)->except(['show'])->middleware('permission:years.view');
        Route::get('year-settings', \App\Livewire\Admin\YearSettings::class)->name('year-settings.index')->middleware('permission:years.edit');

        // Student Affairs Routes
        Route::get('student-affairs/student-status', \App\Livewire\Admin\StudentAffairs\StudentStatus::class)->name('admin.student-affairs.student-status')->middleware('permission:student_status.view');
        Route::get('student-affairs/excuses', \App\Livewire\Admin\StudentAffairs\Excuses::class)->name('admin.student-affairs.excuses')->middleware('permission:student_excuses.view');
        Route::get('student-affairs/seat-numbers', \App\Livewire\Admin\StudentAffairs\SeatNumbers::class)->name('admin.student-affairs.seat-numbers')->middleware('permission:seat_numbers.view');

        // Finance Routes
        Route::get('finance/fee-issuance', \App\Livewire\Admin\Finance\FeeIssuance::class)->name('admin.finance.fee-issuance')->middleware('permission:fee_issuance.view');
        Route::get('finance/fee-payment', \App\Livewire\Admin\Finance\FeePayment::class)->name('admin.finance.fee-payment')->middleware('permission:finance.view');
        Route::get('finance/daily-payments', \App\Livewire\Admin\Finance\DailyPayments::class)->name('admin.finance.daily-payments')->middleware('permission:finance.view');
        Route::get('finance/student-financial-status', \App\Livewire\Admin\Finance\StudentFinancialStatus::class)->name('admin.finance.student-financial-status')->middleware('permission:student_financial_status.view');
        Route::get('finance/wallet-management', \App\Livewire\Admin\Finance\WalletManagement::class)->name('admin.finance.wallet-management')->middleware('permission:finance.view');
        Route::get('finance/wallets-report', \App\Livewire\Admin\Finance\WalletsReport::class)->name('admin.finance.wallets-report')->middleware('permission:finance.view');
        Route::get('finance/students-review', \App\Livewire\Admin\Finance\StudentPaymentsReview::class)->name('admin.finance.students-review')->middleware('permission:finance.view');
        Route::get('finance/print-tickets', [\App\Http\Controllers\Admin\FinanceController::class, 'printTickets'])->name('admin.finance.print-tickets')->middleware('permission:finance.view|fee_issuance.print_ticket|fee_issuance.issue')->middleware('throttle:prints');
        Route::get('finance/discounts', \App\Livewire\Admin\Finance\Discounts\Index::class)->name('admin.finance.discounts')->middleware('permission:discounts.view');

        // Course Routes
        Route::resource('courses', \App\Http\Controllers\Admin\CourseController::class)->except(['show'])->middleware('permission:courses.view');

        // Grades Routes
        Route::resource('grades', \App\Http\Controllers\Admin\GradeController::class)->except(['show'])->middleware('permission:grades.view');
        Route::get('course-registration-settings', \App\Livewire\Admin\GradeSettings\Index::class)->name('course-registration-settings.index')->middleware('permission:course_registration_settings.view');
        Route::get('course-registrations', \App\Livewire\Admin\CourseRegistration\Index::class)->name('course-registrations.index')->middleware('permission:course_registrations.view');
        Route::get('registration-records', \App\Livewire\Admin\RegistrationRecord\Index::class)->name('registration-records.index')->middleware('permission:course_registrations.view');
        Route::get('registration-log', \App\Livewire\Admin\RegistrationLog\Index::class)->name('registration-log.index')->middleware('permission:course_registrations.view');
        Route::get('registration-records/{registration}', \App\Livewire\Admin\RegistrationRecord\Show::class)->name('registration-records.show')->middleware('permission:course_registrations.view');
        Route::get('results/upload', \App\Livewire\Admin\Results\Upload::class)->name('results.upload')->middleware('permission:results.upload');
        Route::get('results/edit', \App\Livewire\Admin\Results\EditResult::class)->name('results.edit')->middleware('permission:results.edit');
        Route::get('results/changes', \App\Livewire\Admin\Results\Changes::class)->name('results.changes')->middleware('permission:results.history');
        Route::get('results/publication', \App\Livewire\Admin\Results\Publication::class)->name('results.publication')->middleware('permission:results.publish');
        Route::get('results/notes', \App\Livewire\Admin\Results\Notes::class)->name('results.notes')->middleware('permission:results.notes');
        Route::get('results/signatures', \App\Livewire\Admin\Results\Signatures::class)->name('results.signatures')->middleware('permission:results.signatures');
        Route::get('results/reports', \App\Livewire\Admin\Results\Reports::class)->name('results.reports')->middleware('permission:results.reports');
        Route::get('results/grade-sheets', [\App\Http\Controllers\Admin\GradeSheetController::class, 'index'])->name('results.grade-sheets.index')->middleware('permission:results.sheets');
        Route::post('results/grade-sheets', [\App\Http\Controllers\Admin\GradeSheetController::class, 'print'])->name('results.grade-sheets.print')->middleware('permission:results.sheets')->middleware('throttle:prints');
        Route::get('results/term-closure', \App\Livewire\Admin\Results\EndOfTerm::class)->name('results.term-closure')->middleware('permission:term_closures.view');

        // Transfer Equivalency Routes
        Route::get('transfer-equivalency', \App\Livewire\Admin\TransferEquivalency\Index::class)->name('admin.transfer-equivalency.index')->middleware('permission:transfer_equivalency.view');

        // Student Routes
        Route::get('students/print-cards', [StudentController::class, 'printCardsIndex'])->name('print.student.cards.index')->middleware('permission:student_cards_print.view');
        Route::post('students/print-cards', [StudentController::class, 'printCards'])->name('print.student.cards.print')->middleware('permission:student_cards_print.view')->middleware('throttle:prints');
        Route::get('students/print-seat-numbers', [StudentController::class, 'printSeatNumbersIndex'])->name('print.seat.numbers.index')->middleware('permission:seat_numbers_print.view');
        Route::post('students/print-seat-numbers', [StudentController::class, 'printSeatNumbers'])->name('print.seat.numbers.print')->middleware('permission:seat_numbers_print.view')->middleware('throttle:prints');
        Route::get('students/print-certificates', [StudentController::class, 'printCertificatesIndex'])->name('print.certificates.index')->middleware('permission:certificates_print.view');
        Route::post('students/print-certificates', [StudentController::class, 'printCertificates'])->name('print.certificates.print')->middleware('permission:certificates_print.view')->middleware('throttle:prints');
        Route::get('students/print-report/{student}', [StudentController::class, 'printReport'])->name('students.print-report')->middleware('permission:student_profile.print_report')->middleware('throttle:prints');
        Route::get('students/search', [\App\Http\Controllers\Admin\StudentController::class, 'searchIndex'])->name('students.search.index')->middleware('permission:student_search.view');
        Route::get('students/bulk-update', \App\Livewire\Admin\Student\BulkUpdate::class)->name('students.bulk-update')->middleware('permission:students.bulk_update');
        Route::resource('students', StudentController::class)->only(['index', 'create', 'show', 'edit']);

        // Student Warning Routes
        Route::get('student-warnings', \App\Livewire\Admin\StudentWarning\Index::class)->name('student-warnings.index')->middleware('permission:student_warnings.view');
        Route::get('student-warnings/create', \App\Livewire\Admin\StudentWarning\Create::class)->name('student-warnings.create')->middleware('permission:student_warnings.create');

        // Student Specialization Transfer Routes
        Route::get('student-transfers', \App\Livewire\Admin\StudentTransfer\Index::class)->name('student-transfers.index')->middleware('permission:student_transfers.view');
        Route::get('student-transfers/{transferRequest}', \App\Livewire\Admin\StudentTransfer\Show::class)->name('student-transfers.show')->middleware('permission:student_transfers.view');

        // Student Search Route
        Route::get('student-search', \App\Livewire\Admin\StudentSearch::class)->name('student-search.index')->middleware('permission:student_search.view');

        // Student Withdrawal Routes
        Route::get('student-withdrawals', \App\Livewire\Admin\StudentWithdrawal\Index::class)->name('student-withdrawals.index')->middleware('permission:student_withdrawals.view');

        // Student Activity Log Route
        Route::get('student-activities', \App\Livewire\Admin\StudentActivity\Index::class)->name('student-activities.index')->middleware('permission:student_activities.view');

        // Academic Advisor Routes
        Route::resource('academic-advisors', AcademicAdvisorController::class)->except(['show'])->middleware('permission:academic_advisors.view');

        // Learning platform: instructors and oversight
        Route::get('instructors', \App\Livewire\Admin\Instructor\Index::class)->name('instructors.index')->middleware('permission:instructors.view');
        Route::get('instructors/create', \App\Livewire\Admin\Instructor\Form::class)->name('instructors.create')->middleware('permission:instructors.create');
        Route::get('instructors/assignments', \App\Livewire\Admin\Instructor\CourseAssignments::class)->name('instructors.assignments')->middleware('permission:instructors.assign_courses');
        Route::get('instructors/{instructor}/edit', \App\Livewire\Admin\Instructor\Form::class)->name('instructors.edit')->middleware('permission:instructors.edit');
        Route::get('learning-platform/materials', \App\Livewire\Admin\Platform\Materials::class)->name('platform.materials')->middleware('permission:learning_platform.view');
        Route::get('learning-platform/materials/{material}/preview', [\App\Http\Controllers\Admin\PlatformMaterialController::class, 'show'])->name('platform.materials.preview')->middleware('permission:learning_platform.view');
        Route::get('learning-platform/student-notifications', \App\Livewire\Admin\Platform\StudentNotifications::class)->name('platform.student-notifications')->middleware('permission:student_notifications.view');
        Route::get('learning-platform/exams', \App\Livewire\Admin\Platform\Exams::class)->name('platform.exams')->middleware('permission:learning_platform.view');
        Route::get('learning-platform/exams/{exam}', \App\Livewire\Admin\Platform\ExamResults::class)->name('platform.exams.results')->middleware('permission:learning_platform.view');
        Route::get('learning-platform/exams/{exam}/export', [\App\Http\Controllers\Admin\PlatformExamExportController::class, 'show'])->name('platform.exams.export')->middleware('permission:learning_platform.view');
        Route::get('surveys', \App\Livewire\Admin\Survey\Index::class)->name('surveys.index')->middleware('permission:surveys.view');
        Route::get('surveys/create', \App\Livewire\Admin\Survey\Form::class)->name('surveys.create')->middleware('permission:surveys.create');
        Route::get('surveys/{survey}/edit', \App\Livewire\Admin\Survey\Form::class)->name('surveys.edit')->middleware('permission:surveys.edit');
        Route::get('surveys/{survey}/results', \App\Livewire\Admin\Survey\Results::class)->name('surveys.results')->middleware('permission:surveys.view');
        Route::get('learning-platform/attempts/{attempt}', \App\Livewire\Admin\Platform\AttemptShow::class)->name('platform.attempts.show')->middleware('permission:learning_platform.view');

        // Reports Routes
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/', \App\Livewire\Admin\Reports\Index::class)->name('index')->middleware('permission:'.implode('|', \App\Livewire\Admin\Reports\Index::hubPermissions()));
            Route::get('enlistment', \App\Livewire\Admin\Reports\EnlistmentReport::class)->name('enlistment')->middleware('permission:reports.enlistment');
            Route::get('study-record', \App\Livewire\Admin\Reports\StudyRecordReport::class)->name('study-record')->middleware('permission:reports.study_record');
            Route::get('registered-courses', \App\Livewire\Admin\Reports\RegisteredCoursesReport::class)->name('registered-courses')->middleware('permission:reports.registered_courses');
            Route::get('unregistered', \App\Livewire\Admin\Reports\UnregisteredStudentsReport::class)->name('unregistered')->middleware('permission:reports.unregistered');
            Route::get('seat-numbers', \App\Livewire\Admin\Reports\SeatNumbersReport::class)->name('seat-numbers')->middleware('permission:reports.seat_numbers');
            Route::get('warnings', \App\Livewire\Admin\Reports\WarningsReport::class)->name('warnings')->middleware('permission:reports.warnings');
            Route::get('grade-sheets', \App\Livewire\Admin\Reports\GradeSheets::class)->name('grade-sheets')->middleware('permission:reports.grade_sheets');
            Route::get('grade-distribution', \App\Livewire\Admin\Reports\GradeDistributionReport::class)->name('grade-distribution')->middleware('permission:reports.grade_distribution');
            Route::get('top-students', \App\Livewire\Admin\Reports\TopStudentsReport::class)->name('top-students')->middleware('permission:reports.top_students');
            Route::get('pending-results', \App\Livewire\Admin\Reports\PendingResultsReport::class)->name('pending-results')->middleware('permission:reports.pending_results');
            Route::get('course-enrollment', \App\Livewire\Admin\Reports\CourseEnrollmentReport::class)->name('course-enrollment')->middleware('permission:reports.course_enrollment');
            Route::get('daily-collections', \App\Livewire\Admin\Reports\DailyCollectionsReport::class)->name('daily-collections')->middleware('permission:reports.daily_collections');
            Route::get('venue-stats', \App\Livewire\Admin\Reports\VenueStatsReport::class)->name('venue-stats')->middleware('permission:reports.venue_stats');
        });

        // Chairman Reports Routes
        Route::get('chairman/semester-stats', \App\Livewire\Admin\Chairman\SemesterStats::class)->name('chairman.semester-stats')->middleware('permission:chairman_reports.students_stats|chairman_reports.registration_stats|chairman_reports.fees_stats');
        Route::get('chairman/finance-report', \App\Livewire\Admin\Chairman\FinanceReport::class)->name('chairman.finance-report')->middleware('permission:chairman_reports.finance_report');

        // User Management Routes
        Route::get('users', \App\Livewire\Admin\User\Index::class)->name('users.index')->middleware('permission:users.view');
        Route::get('users/create', \App\Livewire\Admin\User\Form::class)->name('users.create')->middleware('permission:users.create');
        Route::get('users/{user}/edit', \App\Livewire\Admin\User\Form::class)->name('users.edit')->middleware('permission:users.edit');
        Route::get('roles', \App\Livewire\Admin\Role\Index::class)->name('roles.index')->middleware('permission:roles.view');
        Route::get('roles/create', \App\Livewire\Admin\Role\Form::class)->name('roles.create')->middleware('permission:roles.create');
        Route::get('roles/{role}/edit', \App\Livewire\Admin\Role\Form::class)->name('roles.edit')->middleware('permission:roles.edit');
    });

});
// Advisor Routes
Route::prefix('advisor')->name('advisor.')->group(function () {
    Route::redirect('login', '/admin/login')->name('login');

    Route::middleware(['auth:advisor', 'advisor.active'])->group(function () {
        Route::post('logout', function () {
            Auth::guard('advisor')->logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();

            return redirect()->route('login');
        })->name('logout');

        Route::get('', \App\Livewire\Advisor\Dashboard::class)->name('dashboard');

        Route::get('course-registrations', \App\Livewire\Advisor\CourseRegistration\Index::class)->name('course-registrations.index');
        Route::get('registration-records', \App\Livewire\Advisor\RegistrationRecord\Index::class)->name('registration-records.index');
        Route::get('registration-records/{registration}', \App\Livewire\Advisor\RegistrationRecord\Show::class)->name('registration-records.show');

        Route::get('chat', \App\Livewire\Advisor\Chat\Index::class)->name('chat.index');
        Route::get('chat/messages/{message}/attachment', [\App\Http\Controllers\ChatAttachmentController::class, 'advisor'])->name('chat.attachment');
    });
});

// Instructor (doctor) platform
Route::prefix('instructor')->name('instructor.')->group(function () {
    Route::redirect('login', '/admin/login')->name('login');

    Route::middleware(['auth:instructor', 'instructor.active'])->group(function () {
        Route::post('logout', function () {
            Auth::guard('instructor')->logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();

            return redirect()->route('login');
        })->name('logout');

        Route::get('', \App\Livewire\Instructor\Home::class)->name('home');
        Route::get('timetable', \App\Livewire\Instructor\Timetable::class)->name('timetable');
        Route::get('change-password', \App\Livewire\Instructor\ChangePassword::class)->name('change-password');

        Route::get('courses/{course}', fn (\App\Models\Course $course) => redirect()->route('instructor.courses.materials', [$course, ...request()->only('term')]))->name('courses.show');
        Route::get('courses/{course}/materials', \App\Livewire\Instructor\Course\Materials::class)->name('courses.materials');
        Route::get('courses/{course}/questions', \App\Livewire\Instructor\Course\Questions::class)->name('courses.questions');
        Route::get('courses/{course}/questions/template', [\App\Http\Controllers\Instructor\QuestionTemplateController::class, 'show'])->name('courses.questions.template');
        Route::get('courses/{course}/exams', \App\Livewire\Instructor\Course\Exams::class)->name('courses.exams');
        Route::get('courses/{course}/students', \App\Livewire\Instructor\Course\Students::class)->name('courses.students');
        Route::get('courses/{course}/surveys', \App\Livewire\Instructor\Course\Surveys::class)->name('courses.surveys');
        Route::get('courses/{course}/announcements', \App\Livewire\Instructor\Course\Announcements::class)->name('courses.announcements');
        Route::get('courses/{course}/exams/create', \App\Livewire\Instructor\Exam\Form::class)->name('exams.create');
        Route::get('exams/{exam}/edit', \App\Livewire\Instructor\Exam\Form::class)->name('exams.edit');
        Route::get('exams/{exam}/results', \App\Livewire\Instructor\Exam\Results::class)->name('exams.results');
        Route::get('exams/{exam}/export', [\App\Http\Controllers\Instructor\ExamExportController::class, 'show'])->name('exams.export')->middleware('throttle:prints');
        Route::get('attempts/{attempt}', \App\Livewire\Instructor\Exam\AttemptShow::class)->name('attempts.show');
        Route::get('materials/{material}/file', [\App\Http\Controllers\Instructor\MaterialFileController::class, 'show'])->name('materials.file');
    });
});

// Old /student links (bookmarks, the installed app, notifications already sent) now live at the site root
Route::get('student/{path?}', function (?string $path = null) {
    $query = request()->getQueryString();

    return redirect('/'.ltrim((string) $path, '/').($query ? '?'.$query : ''), 301);
})->where('path', '.*');

// Student Routes — the student platform is the site root
Route::name('student.')->group(function () {
    Route::middleware('guest:student')->group(function () {
        Route::get('login', \App\Livewire\Student\Auth\Login::class)->name('login');
    });

    Route::middleware('auth:student')->group(function () {
        Route::post('logout', function () {
            if (is_string($endpoint = session('student_push_endpoint'))) {
                Auth::guard('student')->user()?->deletePushSubscription($endpoint);
            }

            Auth::guard('student')->logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();

            return redirect()->route('student.login');
        })->name('logout');

        Route::get('surveys', \App\Livewire\Student\Platform\Surveys::class)->name('surveys');

        Route::get('notifications', \App\Livewire\Student\Platform\Notifications::class)->name('notifications');
        Route::get('notifications/{notification}/open', [\App\Http\Controllers\Student\NotificationController::class, 'open'])->name('notifications.open');
        Route::post('push-subscriptions', [\App\Http\Controllers\Student\PushSubscriptionController::class, 'store'])->name('push-subscriptions.store')->middleware('throttle:push-subscriptions');
        Route::delete('push-subscriptions', [\App\Http\Controllers\Student\PushSubscriptionController::class, 'destroy'])->name('push-subscriptions.destroy')->middleware('throttle:push-subscriptions');

        Route::middleware('student.surveys')->group(function () {
            Route::get('', \App\Livewire\Student\Dashboard::class)->name('dashboard');

            Route::get('status-statement', \App\Livewire\Student\StatusStatement::class)->name('status-statement');

            Route::middleware('student.active')->group(function () {
                Route::get('course-registrations', \App\Livewire\Student\CourseRegistration\Index::class)->name('course-registrations.index');
                Route::get('registration-records', \App\Livewire\Student\RegistrationRecord\Index::class)->name('registration-records.index');
                Route::get('change-password', \App\Livewire\Student\ChangePassword::class)->name('change-password');
                Route::get('change-photo', \App\Livewire\Student\ChangePhoto::class)->name('change-photo');
                Route::get('exam-schedule', \App\Livewire\Student\ExamSchedule::class)->name('exam-schedule');
                Route::get('print-seat-number', \App\Http\Controllers\Student\SeatNumberPrintController::class)->name('print-seat-number')->middleware('throttle:prints');

                Route::get('advisor-chat', \App\Livewire\Student\Platform\AdvisorChat::class)->name('chat');
                Route::get('advisor-chat/messages/{message}/attachment', [\App\Http\Controllers\ChatAttachmentController::class, 'student'])->name('chat.attachment');

                // Learning platform
                Route::get('courses', \App\Livewire\Student\Platform\Courses::class)->name('courses.index');
                Route::get('courses/{course}', \App\Livewire\Student\Platform\CourseShow::class)->name('courses.show');
                Route::get('timetable', \App\Livewire\Student\Platform\Timetable::class)->name('timetable');
                Route::get('exams', \App\Livewire\Student\Platform\Exams::class)->name('exams.index');
                Route::get('exams/{exam}', \App\Livewire\Student\Platform\ExamRoom::class)->name('exams.take');
                Route::get('materials/{material}', [\App\Http\Controllers\Student\MaterialController::class, 'show'])->name('materials.show');
                Route::get('materials/{material}/file', [\App\Http\Controllers\Student\MaterialController::class, 'stream'])->name('materials.stream')->middleware(['signed', 'throttle:60,1']);
                Route::get('materials/{material}/download', [\App\Http\Controllers\Student\MaterialController::class, 'download'])->name('materials.download')->middleware('throttle:20,1');
            });
        });
    });
});
