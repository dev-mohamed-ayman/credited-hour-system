<?php

namespace Database\Seeders;

use App\Enums\DayOfWeek;
use App\Enums\ExamResultVisibility;
use App\Enums\ExamStatus;
use App\Enums\InstructorTitle;
use App\Enums\MaterialDownloadPolicy;
use App\Enums\QuestionType;
use App\Enums\RegistrationStatus;
use App\Enums\Semester;
use App\Enums\SurveyQuestionType;
use App\Models\Course;
use App\Models\CourseInstructor;
use App\Models\CourseMaterial;
use App\Models\CourseMaterialView;
use App\Models\Exam;
use App\Models\Grade;
use App\Models\Instructor;
use App\Models\LectureSchedule;
use App\Models\Question;
use App\Models\Registration;
use App\Models\RegistrationCourse;
use App\Models\Student;
use App\Models\Survey;
use App\Models\Venue;
use App\Models\Year;
use App\Services\Platform\ExamAttemptService;
use App\Services\Platform\QuestionBankService;
use App\Services\Platform\SurveyService;
use App\Support\AcademicTerm;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Learning-platform walk-through on top of DemoDataSeeder: doctors, a student
 * enrolled in four courses, real PDF files, Arabic question banks, and exams
 * in every state (open now, upcoming, finished with results, draft).
 *
 * Safe to re-run — every record is keyed on a natural identifier.
 *
 * php artisan db:seed --class=PlatformDemoSeeder
 */
class PlatformDemoSeeder extends Seeder
{
    private const PASSWORD = 'Demo@1234';

    private const STUDENT_USERNAME = 'CS250099';

    public function run(): void
    {
        if (Course::where('code', 'CS101')->doesntExist() || AcademicTerm::current() === null) {
            $this->call(DemoDataSeeder::class);
        }

        $term = AcademicTerm::current();
        $courses = Course::whereIn('code', ['CS101', 'CS102', 'CS103', 'CS104', 'CS105', 'CS201', 'CS202', 'CS203'])->get()->keyBy('code');

        $instructors = $this->seedInstructors($courses, $term);
        $student = $this->seedStudent($courses, $term);
        $this->seedTimetable($courses, $term);
        $this->seedMaterials($courses, $term, $instructors);
        $this->seedQuestionBanks($courses, $instructors);
        $this->seedExams($courses, $term, $instructors, $student);
        $this->seedSurvey($courses, $term);

        $this->command?->newLine();
        $this->command?->info('تم تجهيز بيانات المنصة التعليمية.');
        $this->command?->table(['الحساب', 'اسم المستخدم', 'الرابط', 'ماذا تجرب'], [
            ['طالب المنصة', self::STUDENT_USERNAME, '/student/login', 'أول دخول: استبيانان إجباريان، ثم 4 مواد وملفات وجدول وامتحانات'],
            ['الأدمن', '—', '/surveys', 'نتائج استبيان تقييم منتصف الترم'],
            ['د. أحمد سامي', 'dr.ahmed', '/instructor/login', 'CS101 + CS102: محتوى، بنك أسئلة، امتحانات بنتائج'],
            ['أ.د. منى عادل', 'dr.mona', '/instructor/login', 'CS103 + CS104 + CS105'],
            ['د. خالد فؤاد', 'dr.khaled', '/instructor/login', 'مواد الفرقة الثانية (بدون محتوى) لتجربة البداية من الصفر'],
            ['طلاب آخرين', 'CS250004 / FS250101 / FS250102', '/student/login', 'حلّوا امتحان CS101 المنتهي'],
        ]);
        $this->command?->info('كلمة المرور لكل الحسابات: '.self::PASSWORD);
    }

    /**
     * @param  Collection<string, Course>  $courses
     * @return array<string, Instructor>
     */
    private function seedInstructors(Collection $courses, AcademicTerm $term): array
    {
        $definitions = [
            'dr.ahmed' => ['name' => 'أحمد سامي', 'title' => InstructorTitle::LECTURER, 'courses' => ['CS101', 'CS102']],
            'dr.mona' => ['name' => 'منى عادل', 'title' => InstructorTitle::PROFESSOR, 'courses' => ['CS103', 'CS104', 'CS105']],
            'dr.khaled' => ['name' => 'خالد فؤاد', 'title' => InstructorTitle::ASSOCIATE_PROFESSOR, 'courses' => ['CS201', 'CS202', 'CS203']],
        ];

        $instructors = [];

        foreach ($definitions as $username => $definition) {
            $instructor = Instructor::withTrashed()->updateOrCreate(['username' => $username], [
                'name' => $definition['name'],
                'title' => $definition['title'],
                'email' => $username.'@aboukir.test',
                'password' => self::PASSWORD,
                'is_active' => true,
                'deleted_at' => null,
            ]);

            foreach ($definition['courses'] as $code) {
                if ($course = $courses->get($code)) {
                    CourseInstructor::firstOrCreate(['course_id' => $course->id, 'instructor_id' => $instructor->id, 'year_id' => $term->yearId, 'semester' => $term->semester->value]);
                }
            }

            $instructors[$username] = $instructor;
        }

        $previousYear = Year::where('id', '!=', $term->yearId)->orderByDesc('id')->first();

        if ($previousYear && $courses->has('CS101')) {
            CourseInstructor::firstOrCreate(['course_id' => $courses['CS101']->id, 'instructor_id' => $instructors['dr.ahmed']->id, 'year_id' => $previousYear->id, 'semester' => Semester::FIRST->value]);
        }

        return $instructors;
    }

    /**
     * @param  Collection<string, Course>  $courses
     */
    private function seedStudent(Collection $courses, AcademicTerm $term): Student
    {
        $template = Student::where('username', 'CS250001')->first() ?? Student::firstOrFail();

        $student = Student::firstOrCreate(['username' => self::STUDENT_USERNAME], [
            'name' => 'يوسف محمود (طالب المنصة)',
            'certificate_type_id' => $template->certificate_type_id,
            'national_id' => '30501019900991',
            'gender' => 'male',
            'status' => $template->status,
            'study_status' => $template->study_status,
            'application_category' => $template->application_category,
            'department_id' => $template->department_id,
            'level_id' => $courses['CS101']->level_id ?? $template->level_id,
            'year_id' => $term->yearId,
            'semester' => $term->semester->value,
            'academic_advisor_id' => $template->academic_advisor_id,
            'password' => self::PASSWORD,
            'plain_password' => self::PASSWORD,
            'military_education_passed' => false,
        ]);

        if ($student->section_number === null) {
            $student->forceFill(['section_number' => 1])->saveQuietly();
        }

        $registration = Registration::firstOrCreate(
            ['student_id' => $student->id, 'year_id' => $term->yearId, 'semester' => $term->semester->value],
            ['status' => RegistrationStatus::APPROVED]
        );
        $registration->update(['status' => RegistrationStatus::APPROVED]);

        $pending = Grade::where('is_pending_default', true)->first();

        foreach (['CS101', 'CS102', 'CS103', 'CS104'] as $code) {
            RegistrationCourse::firstOrCreate(['registration_id' => $registration->id, 'course_id' => $courses[$code]->id], ['grade_id' => $pending?->id]);
        }

        return $student;
    }

    /**
     * @param  Collection<string, Course>  $courses
     */
    private function seedTimetable(Collection $courses, AcademicTerm $term): void
    {
        $venues = Venue::query()->orderBy('id')->get();

        if ($venues->isEmpty()) {
            return;
        }

        $slots = [
            ['CS102', DayOfWeek::MONDAY, '11:00', '12:30'],
            ['CS104', DayOfWeek::TUESDAY, '09:00', '10:30'],
            ['CS104', DayOfWeek::WEDNESDAY, '13:00', '14:30'],
            ['CS101', DayOfWeek::THURSDAY, '10:00', '11:30'],
            ['CS102', DayOfWeek::SATURDAY, '12:00', '13:30'],
        ];

        foreach ($slots as $index => [$code, $day, $start, $end]) {
            LectureSchedule::firstOrCreate(
                ['course_id' => $courses[$code]->id, 'day' => $day->value, 'start_time' => $start.':00'],
                ['venue_id' => $venues[$index % $venues->count()]->id, 'year_id' => $term->yearId, 'end_time' => $end.':00', 'section_numbers' => [1]]
            );
        }
    }

    /**
     * @param  Collection<string, Course>  $courses
     * @param  array<string, Instructor>  $instructors
     */
    private function seedMaterials(Collection $courses, AcademicTerm $term, array $instructors): void
    {
        $courses['CS102']->update(['allow_material_downloads' => true]);

        $catalogue = [
            'CS101' => ['dr.ahmed', [
                ['الأسبوع الأول', 'مقدمة عن البرمجة والخوارزميات', 'Introduction to Programming', 6, true, MaterialDownloadPolicy::INHERIT],
                ['الأسبوع الأول', 'تمارين المحاضرة الأولى', 'Lecture 1 Exercises', 3, true, MaterialDownloadPolicy::ALLOW],
                ['الأسبوع الثاني', 'المتغيرات وأنواع البيانات', 'Variables and Data Types', 8, true, MaterialDownloadPolicy::INHERIT],
                ['الأسبوع الثالث', 'الجمل الشرطية والتكرار', 'Conditions and Loops', 10, true, MaterialDownloadPolicy::INHERIT],
                ['الأسبوع الثالث', 'مسودة المحاضرة القادمة (مخفية)', 'Functions (draft)', 4, false, MaterialDownloadPolicy::INHERIT],
            ]],
            'CS102' => ['dr.ahmed', [
                ['الأسبوع الأول', 'المنطق الرياضي', 'Propositional Logic', 7, true, MaterialDownloadPolicy::INHERIT],
                ['الأسبوع الثاني', 'المجموعات والعلاقات', 'Sets and Relations', 6, true, MaterialDownloadPolicy::INHERIT],
                ['ملخصات', 'ملخص الفصل الأول (قابل للتحميل)', 'Chapter 1 Summary', 2, true, MaterialDownloadPolicy::INHERIT],
            ]],
            'CS103' => ['dr.mona', [
                ['الوحدة الأولى', 'مكونات الحاسب', 'Computer Components', 5, true, MaterialDownloadPolicy::INHERIT],
                ['الوحدة الأولى', 'أنظمة العد', 'Number Systems', 6, true, MaterialDownloadPolicy::DENY],
            ]],
            'CS104' => ['dr.mona', [
                ['محاضرات', 'مهارات العرض والتقديم', 'Presentation Skills', 4, true, MaterialDownloadPolicy::INHERIT],
            ]],
        ];

        foreach ($catalogue as $code => [$username, $files]) {
            foreach ($files as $order => [$section, $title, $englishTitle, $pages, $published, $policy]) {
                $this->material($courses[$code], $term, $instructors[$username], $section, $title, $englishTitle, $pages, $published, $policy, $order + 1, now()->subDays(20 - $order * 4));
            }
        }

        $previousYear = Year::where('id', '!=', $term->yearId)->orderByDesc('id')->first();

        if ($previousYear) {
            $previous = new AcademicTerm($previousYear->id, Semester::FIRST, (string) $previousYear->year);
            $this->material($courses['CS101'], $previous, $instructors['dr.ahmed'], 'مراجعة', 'مراجعة نهائية (ترم سابق)', 'Final Revision', 5, true, MaterialDownloadPolicy::INHERIT, 1, now()->subYear());
            $this->material($courses['CS101'], $previous, $instructors['dr.ahmed'], 'مراجعة', 'نماذج امتحانات سابقة', 'Past Exams', 4, true, MaterialDownloadPolicy::INHERIT, 2, now()->subYear());
        }

        $student = Student::where('username', self::STUDENT_USERNAME)->first();
        $viewed = CourseMaterial::where('course_id', $courses['CS101']->id)->where('year_id', $term->yearId)->where('is_published', true)->orderBy('sort_order')->take(2)->get();

        foreach ($viewed as $material) {
            CourseMaterialView::firstOrCreate(['course_material_id' => $material->id, 'student_id' => $student->id], ['first_viewed_at' => now()->subDays(3), 'last_viewed_at' => now()->subDay(), 'views_count' => 2]);
        }
    }

    private function material(Course $course, AcademicTerm $term, Instructor $instructor, string $section, string $title, string $englishTitle, int $pages, bool $published, MaterialDownloadPolicy $policy, int $order, \DateTimeInterface $date): void
    {
        $existing = CourseMaterial::where('course_id', $course->id)->where('year_id', $term->yearId)->where('semester', $term->semester->value)->where('title', $title)->first();

        if ($existing && Storage::disk(CourseMaterial::DISK)->exists($existing->file_path)) {
            return;
        }

        $path = 'course-materials/'.$course->id.'/'.Str::uuid().'.pdf';
        $content = $this->pdf($course->code.' - '.$englishTitle, $pages);
        Storage::disk(CourseMaterial::DISK)->put($path, $content);

        $attributes = [
            'instructor_id' => $instructor->id,
            'description' => $published ? 'ملف المحاضرة بصيغة PDF — '.$pages.' صفحات.' : null,
            'section_title' => $section,
            'sort_order' => $order,
            'file_path' => $path,
            'original_name' => Str::slug($englishTitle).'.pdf',
            'size' => strlen($content),
            'download_policy' => $policy,
            'is_published' => $published,
            'published_at' => $published ? $date : null,
        ];

        if ($existing) {
            $existing->update($attributes);

            return;
        }

        $material = CourseMaterial::create(['course_id' => $course->id, 'year_id' => $term->yearId, 'semester' => $term->semester, 'title' => $title] + $attributes);
        $material->forceFill(['created_at' => $date])->saveQuietly();
    }

    /**
     * @param  Collection<string, Course>  $courses
     * @param  array<string, Instructor>  $instructors
     */
    private function seedQuestionBanks(Collection $courses, array $instructors): void
    {
        $bank = app(QuestionBankService::class);

        foreach ($this->questionCatalogue() as $code => [$username, $questions]) {
            foreach ($questions as [$topic, $body, $answer, $options]) {
                if (Question::where('course_id', $courses[$code]->id)->where('body', $body)->exists()) {
                    continue;
                }

                $type = $options === null ? QuestionType::TRUE_FALSE : QuestionType::SINGLE_CHOICE;
                $correct = $options === null ? ($answer ? 0 : 1) : (int) $answer;

                $bank->create($courses[$code], $instructors[$username], $type, $body, $topic, $options ?? [], $correct);
            }
        }
    }

    /**
     * @param  Collection<string, Course>  $courses
     * @param  array<string, Instructor>  $instructors
     */
    private function seedExams(Collection $courses, AcademicTerm $term, array $instructors, Student $student): void
    {
        $base = ['year_id' => $term->yearId, 'semester' => $term->semester->value, 'shuffle_options' => true];

        $this->exam($courses['CS101'], $instructors['dr.ahmed'], 'اختبار قصير (1) — أساسيات البرمجة', $base + [
            'instructions' => "اقرأ كل سؤال جيدًا قبل الإجابة.\nلا يُسمح باستخدام أي مراجع.",
            'starts_at' => now()->subHour(), 'ends_at' => now()->addDays(3), 'duration_minutes' => 15,
            'questions_count' => 10, 'total_marks' => 10, 'result_visibility' => ExamResultVisibility::IMMEDIATE, 'show_correct_answers' => true,
        ]);

        $this->exam($courses['CS101'], $instructors['dr.ahmed'], 'اختبار منتصف الفصل', $base + [
            'starts_at' => now()->addDays(5)->setTime(10, 0), 'ends_at' => now()->addDays(5)->setTime(13, 0), 'duration_minutes' => 45,
            'questions_count' => 20, 'total_marks' => 20, 'result_visibility' => ExamResultVisibility::AFTER_CLOSE, 'topics' => null,
        ]);

        $this->exam($courses['CS102'], $instructors['dr.ahmed'], 'اختبار المنطق الرياضي', $base + [
            'starts_at' => now()->subMinutes(30), 'ends_at' => now()->addDays(2), 'duration_minutes' => 20,
            'questions_count' => 8, 'total_marks' => 16, 'result_visibility' => ExamResultVisibility::MANUAL,
        ]);

        $this->exam($courses['CS103'], $instructors['dr.mona'], 'اختبار الوحدة الأولى (مسودة)', $base + [
            'starts_at' => now()->addWeek(), 'ends_at' => now()->addWeek()->addHours(2), 'duration_minutes' => 30,
            'questions_count' => 10, 'total_marks' => 10, 'result_visibility' => ExamResultVisibility::IMMEDIATE,
        ], ExamStatus::DRAFT);

        $finished = $this->exam($courses['CS101'], $instructors['dr.ahmed'], 'اختبار تمهيدي (انتهى)', $base + [
            'starts_at' => now()->subMinutes(10), 'ends_at' => now()->addHour(), 'duration_minutes' => 20,
            'questions_count' => 10, 'total_marks' => 10, 'result_visibility' => ExamResultVisibility::IMMEDIATE, 'show_correct_answers' => true,
        ]);

        if ($finished->attempts()->doesntExist()) {
            $participants = Student::whereIn('username', [self::STUDENT_USERNAME, 'CS250004', 'FS250101', 'FS250102'])->get();
            $service = app(ExamAttemptService::class);

            foreach ($participants as $index => $participant) {
                if (! app(\App\Services\Platform\CourseAccessService::class)->studentCanAccessExam($participant, $finished)) {
                    continue;
                }

                $attempt = $service->start($finished, $participant, 'seed-'.$participant->id);
                $accuracy = [0.8, 0.6, 0.9, 0.4][$index % 4];

                foreach ($attempt->questions()->get() as $item) {
                    $options = collect($item->options())->pluck('id');
                    $choice = mt_rand() / mt_getrandmax() < $accuracy ? $item->correct_option_id : $options->first(fn ($id) => $id !== $item->correct_option_id);
                    $service->answer($attempt, $item->id, $choice);
                }

                $service->submit($attempt);
                $startedAt = now()->subDays(7)->setTime(10, 5 + $index * 3);
                $attempt->forceFill([
                    'started_at' => $startedAt,
                    'expires_at' => $startedAt->copy()->addMinutes(20),
                    'submitted_at' => $startedAt->copy()->addMinutes(9 + $index * 2),
                    'focus_lost_count' => $index === 3 ? 4 : 0,
                    'session_token' => null,
                ])->save();
            }
        }

        $finished->update(['starts_at' => now()->subDays(7)->setTime(10, 0), 'ends_at' => now()->subDays(7)->setTime(12, 0)]);
    }

    /**
     * An active course-evaluation survey on CS101 + CS102, already answered by the other demo students.
     *
     * @param  Collection<string, Course>  $courses
     */
    private function seedSurvey(Collection $courses, AcademicTerm $term): void
    {
        $survey = Survey::firstOrCreate(
            ['title' => 'تقييم منتصف الترم', 'year_id' => $term->yearId, 'semester' => $term->semester->value],
            ['description' => 'رأيك يساعدنا على تحسين المواد وطريقة التدريس. الإجابات سرية ولا تظهر باسمك.', 'is_active' => true, 'show_results_to_instructors' => true]
        );

        $survey->courses()->syncWithoutDetaching([$courses['CS101']->id, $courses['CS102']->id]);

        if ($survey->questions()->doesntExist()) {
            $questions = [
                [SurveyQuestionType::RATING, 'وضوح شرح عضو هيئة التدريس للمادة', null, true],
                [SurveyQuestionType::RATING, 'مدى فائدة المحتوى والملفات المرفوعة على المنصة', null, true],
                [SurveyQuestionType::RATING, 'عدالة الامتحانات القصيرة', null, true],
                [SurveyQuestionType::CHOICE, 'مستوى صعوبة المادة بالنسبة لك', ['سهلة', 'متوسطة', 'صعبة'], true],
                [SurveyQuestionType::TEXT, 'اقتراحات لتحسين المادة', null, false],
            ];

            foreach ($questions as $order => [$type, $body, $options, $required]) {
                $survey->questions()->create(['type' => $type, 'body' => $body, 'options' => $options, 'is_required' => $required, 'sort_order' => $order + 1]);
            }
        }

        if ($survey->responses()->exists()) {
            return;
        }

        $service = app(SurveyService::class);
        $comments = ['الشرح ممتاز لكن نحتاج أمثلة أكثر', 'الملفات منظمة جدًا', null, 'ياريت امتحانات قصيرة أكثر'];
        $questionIds = $survey->questions()->pluck('id')->all();

        foreach (Student::whereIn('username', ['CS250004', 'FS250101', 'FS250102'])->get() as $index => $respondent) {
            foreach ($service->pendingFor($respondent) as $item) {
                if ($item['survey']->id !== $survey->id) {
                    continue;
                }

                $service->submit($respondent, $survey, $item['course'], [
                    $questionIds[0] => [5, 4, 3][$index % 3],
                    $questionIds[1] => [4, 5, 4][$index % 3],
                    $questionIds[2] => [3, 4, 5][$index % 3],
                    $questionIds[3] => $index % 3,
                    $questionIds[4] => $comments[$index % 4],
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function exam(Course $course, Instructor $instructor, string $title, array $attributes, ExamStatus $status = ExamStatus::PUBLISHED): Exam
    {
        $exam = Exam::firstOrNew(['course_id' => $course->id, 'title' => $title, 'year_id' => $attributes['year_id'], 'semester' => $attributes['semester']]);

        if (! $exam->exists) {
            $exam->fill($attributes + ['instructor_id' => $instructor->id, 'status' => $status])->save();
        }

        return $exam;
    }

    /**
     * A real multi-page PDF (Helvetica text) so the protected viewer has something to render.
     */
    private function pdf(string $title, int $pageCount): string
    {
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';
        $kids = [];
        $escape = fn (string $text) => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);

        $paragraph = 'This page is part of the Aboukir High Institutes learning platform demo. It contains sample lecture notes, definitions and worked examples so that the protected viewer, zoom and page navigation can be tested.';

        for ($page = 1; $page <= $pageCount; $page++) {
            $pageId = 5 + ($page - 1) * 2;
            $contentId = $pageId + 1;
            $kids[] = "{$pageId} 0 R";

            $stream = "0.08 0.29 0.21 rg 0 760 612 32 re f\n";
            $stream .= 'BT /F2 16 Tf 1 1 1 rg 40 771 Td ('.$escape($title).") Tj ET\n";
            $stream .= 'BT /F2 22 Tf 0.08 0.29 0.21 rg 40 700 Td ('.$escape("Section {$page}: Key Concepts").") Tj ET\n";
            $y = 660;

            foreach (str_split($paragraph.' '.$paragraph, 88) as $line) {
                $stream .= "BT /F1 12 Tf 0.15 0.15 0.15 rg 40 {$y} Td (".$escape(trim($line)).") Tj ET\n";
                $y -= 18;
            }

            foreach (range(1, 6) as $point) {
                $y -= 10;
                $stream .= "BT /F1 12 Tf 0.15 0.15 0.15 rg 55 {$y} Td (".$escape("{$point}. Example {$page}.{$point}: definition, explanation and a short exercise.").") Tj ET\n";
                $y -= 8;
            }

            $stream .= "0.85 0.65 0.13 rg 40 120 532 2 re f\n";
            $stream .= 'BT /F1 10 Tf 0.4 0.4 0.4 rg 40 100 Td ('.$escape("Page {$page} of {$pageCount}").") Tj ET\n";

            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$contentId} 0 R >>";
            $objects[$contentId] = '<< /Length '.strlen($stream)." >>\nstream\n{$stream}endstream";
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.$pageCount.' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= 'xref
0 '.(count($objects) + 1)."\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }

    /**
     * [topic, body, answer, options]: answer is the 0-based correct index, or a bool for true/false (options = null).
     *
     * @return array<string, array{0: string, 1: list<array{0: string, 1: string, 2: int|bool, 3: list<string>|null}>}>
     */
    private function questionCatalogue(): array
    {
        return [
            'CS101' => ['dr.ahmed', [
                ['المقدمة', 'ما هي الخوارزمية؟', 1, ['لغة برمجة', 'مجموعة خطوات مرتبة لحل مشكلة', 'جهاز إلكتروني', 'نوع من البيانات']],
                ['المقدمة', 'أي مما يلي يُعد لغة برمجة؟', 2, ['HTML', 'Windows', 'Python', 'Excel']],
                ['المقدمة', 'المترجم (Compiler) يحوّل الكود المصدري إلى لغة الآلة.', true, null],
                ['المقدمة', 'خريطة التدفق (Flowchart) تُستخدم لتمثيل الخوارزمية بالرسم.', true, null],
                ['المقدمة', 'الرمز المستخدم في خريطة التدفق لاتخاذ قرار هو:', 0, ['المعين', 'المستطيل', 'الدائرة', 'متوازي الأضلاع']],
                ['المتغيرات', 'أي نوع بيانات مناسب لتخزين الرقم 3.14؟', 1, ['int', 'float', 'bool', 'char']],
                ['المتغيرات', 'قيمة المتغير من النوع bool تكون:', 3, ['أي رقم', 'نص', 'حرف واحد', 'True أو False']],
                ['المتغيرات', 'يمكن أن يبدأ اسم المتغير برقم في معظم لغات البرمجة.', false, null],
                ['المتغيرات', 'ناتج 7 % 3 يساوي:', 0, ['1', '2', '3', '0']],
                ['المتغيرات', 'ناتج العملية 2 + 3 * 4 يساوي:', 2, ['20', '24', '14', '9']],
                ['المتغيرات', 'الثابت (Constant) قيمته يمكن تغييرها أثناء تشغيل البرنامج.', false, null],
                ['المتغيرات', 'أي مما يلي يُعد نصًا (String)؟', 1, ['42', '"مرحبا"', 'True', '3.5']],
                ['الشروط والتكرار', 'الجملة المستخدمة لاتخاذ قرار في البرمجة هي:', 0, ['if', 'for', 'print', 'return']],
                ['الشروط والتكرار', 'الحلقة for تُستخدم عندما يكون عدد مرات التكرار معروفًا غالبًا.', true, null],
                ['الشروط والتكرار', 'كم مرة تُنفَّذ الحلقة: for i in range(5)؟', 2, ['4', '6', '5', '0']],
                ['الشروط والتكرار', 'الحلقة while تتوقف عندما يصبح الشرط:', 1, ['صحيحًا', 'خاطئًا', 'صفرًا دائمًا', 'نصًا']],
                ['الشروط والتكرار', 'الأمر break يُستخدم لـ:', 3, ['تكرار الحلقة', 'طباعة النتيجة', 'تعريف دالة', 'الخروج من الحلقة']],
                ['الشروط والتكرار', 'العامل المنطقي and يعطي True إذا كان الطرفان True فقط.', true, null],
                ['الشروط والتكرار', 'ناتج الشرط (5 > 3) or (2 > 4) هو:', 0, ['True', 'False', 'خطأ', 'لا شيء']],
                ['الشروط والتكرار', 'الحلقة اللانهائية لا يمكن أن تحدث مع while.', false, null],
                ['الدوال', 'الكلمة المستخدمة لإرجاع قيمة من الدالة هي:', 1, ['break', 'return', 'continue', 'pass']],
                ['الدوال', 'الدالة تساعد على تقليل تكرار الكود.', true, null],
                ['الدوال', 'القيم التي تُمرَّر للدالة عند استدعائها تسمى:', 2, ['متغيرات عامة', 'ثوابت', 'معاملات (Arguments)', 'حلقات']],
                ['الدوال', 'يمكن للدالة أن تستدعي نفسها، ويسمى ذلك:', 0, ['التعاود (Recursion)', 'التكرار الخطي', 'الترجمة', 'التصريح']],
            ]],
            'CS102' => ['dr.ahmed', [
                ['المنطق', 'ما قيمة العبارة (p ∧ ¬p)؟', 1, ['صحيحة دائمًا', 'خاطئة دائمًا', 'تعتمد على p', 'غير معرّفة']],
                ['المنطق', 'العبارة الشرطية p → q تكون خاطئة فقط عندما تكون p صحيحة و q خاطئة.', true, null],
                ['المنطق', 'نفي العبارة "كل الطلاب حاضرون" هو:', 2, ['كل الطلاب غائبون', 'لا يوجد طالب حاضر', 'يوجد طالب واحد على الأقل غائب', 'بعض الطلاب حاضرون']],
                ['المنطق', 'العبارة (p ∨ ¬p) تحصيل حاصل (Tautology).', true, null],
                ['المنطق', 'عدد صفوف جدول الصواب لعبارة بها 3 متغيرات هو:', 3, ['3', '6', '9', '8']],
                ['المنطق', 'عكس العبارة p → q هو q → p.', true, null],
                ['المجموعات', 'إذا كانت A = {1,2,3} و B = {2,3,4} فإن A ∩ B =', 0, ['{2,3}', '{1,4}', '{1,2,3,4}', '∅']],
                ['المجموعات', 'عدد المجموعات الجزئية لمجموعة بها 4 عناصر هو:', 2, ['4', '8', '16', '12']],
                ['المجموعات', 'المجموعة الخالية مجموعة جزئية من أي مجموعة.', true, null],
                ['المجموعات', 'إذا كانت |A| = 3 و |B| = 2 فإن |A × B| =', 1, ['5', '6', '9', '8']],
                ['المجموعات', 'العلاقة الانعكاسية تحقق (a, a) لكل عنصر a.', true, null],
                ['المجموعات', 'اتحاد مجموعتين منفصلتين يكون دائمًا مجموعة خالية.', false, null],
            ]],
            'CS103' => ['dr.mona', [
                ['المكونات', 'وحدة المعالجة المركزية يُرمز لها بـ:', 0, ['CPU', 'RAM', 'ROM', 'HDD']],
                ['المكونات', 'الذاكرة RAM ذاكرة دائمة لا تفقد بياناتها عند انقطاع الكهرباء.', false, null],
                ['المكونات', 'أي مما يلي يُعد وحدة إدخال؟', 2, ['الشاشة', 'الطابعة', 'لوحة المفاتيح', 'السماعات']],
                ['المكونات', 'وحدة قياس سرعة المعالج هي:', 1, ['البايت', 'الجيجاهرتز', 'البكسل', 'الواط']],
                ['أنظمة العد', 'الرقم الثنائي 1010 يساوي في النظام العشري:', 3, ['8', '12', '5', '10']],
                ['أنظمة العد', 'النظام الست عشري يستخدم الأرقام من 0 إلى 9 والحروف من A إلى F.', true, null],
                ['أنظمة العد', 'البايت يتكون من:', 0, ['8 بت', '4 بت', '16 بت', '10 بت']],
                ['أنظمة العد', 'الرقم العشري 7 يساوي في النظام الثنائي:', 1, ['110', '111', '101', '1000']],
                ['أنظمة العد', 'كيلوبايت يساوي 1024 بايت.', true, null],
                ['المكونات', 'نظام التشغيل يُعد من البرمجيات التطبيقية.', false, null],
                ['المكونات', 'أي مما يلي وحدة تخزين ثانوية؟', 3, ['المسجلات', 'الذاكرة المخبئية', 'RAM', 'القرص الصلب SSD']],
                ['أنظمة العد', 'الرقم الست عشري F يساوي في العشري:', 2, ['14', '16', '15', '10']],
            ]],
        ];
    }
}
