<?php

namespace App\Livewire\Instructor\Exam;

use App\Enums\ExamResultVisibility;
use App\Enums\ExamStatus;
use App\Models\Course;
use App\Models\Exam;
use App\Models\Instructor;
use App\Models\Question;
use App\Services\Platform\CourseAccessService;
use App\Services\StudentNotifier;
use App\Support\AcademicTerm;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class Form extends Component
{
    #[Locked]
    public int $courseId = 0;

    #[Locked]
    public ?int $examId = null;

    #[Url(as: 'term', except: '')]
    public string $termKey = '';

    #[Locked]
    public bool $locked = false;

    public string $title = '';

    public string $instructions = '';

    public string $starts_at = '';

    public string $ends_at = '';

    public int $duration_minutes = 30;

    public int $questions_count = 20;

    public string $total_marks = '20';

    /**
     * @var list<string>
     */
    public array $topics = [];

    public bool $shuffle_options = true;

    public bool $require_fullscreen = true;

    public string $max_violations = '3';

    public int $max_attempts = 1;

    public string $result_visibility = 'immediate';

    public bool $show_correct_answers = false;

    public function mount(CourseAccessService $access, ?int $course = null, ?int $exam = null): void
    {
        $instructor = $this->instructor();

        if ($exam !== null) {
            $model = Exam::find($exam);
            $term = $model ? new AcademicTerm($model->year_id, $model->semester) : null;

            if ($model === null || ! $access->instructorTeaches($instructor, $model->course_id, $term) || ! $term->equals(AcademicTerm::current())) {
                session()->flash('error', 'لا يمكنك تعديل هذا الامتحان.');
                $this->redirectRoute('instructor.home');

                return;
            }

            $this->examId = $model->id;
            $this->courseId = $model->course_id;
            $this->termKey = $term->key();
            $this->locked = $model->isLocked();
            $this->fill($model->only(['title', 'duration_minutes', 'questions_count', 'shuffle_options', 'require_fullscreen', 'show_correct_answers', 'max_attempts']));
            $this->max_violations = (string) ($model->max_violations ?? '');
            $this->instructions = (string) $model->instructions;
            $this->total_marks = formatMark($model->total_marks);
            $this->topics = $model->topics ?? [];
            $this->result_visibility = $model->result_visibility->value;
            $this->starts_at = $model->starts_at->format('Y-m-d\TH:i');
            $this->ends_at = $model->ends_at->format('Y-m-d\TH:i');

            return;
        }

        $term = AcademicTerm::current();

        if ($course === null || $term === null || ! $access->instructorTeaches($instructor, $course, $term)) {
            session()->flash('error', 'يمكن إنشاء الامتحانات لمواد الترم الحالي المسندة إليك فقط.');
            $this->redirectRoute('instructor.home');

            return;
        }

        $this->courseId = $course;
        $this->termKey = $term->key();
        $start = now()->addDay()->setTime(10, 0);
        $this->starts_at = $start->format('Y-m-d\TH:i');
        $this->ends_at = $start->copy()->addHours(2)->format('Y-m-d\TH:i');
        $this->questions_count = min(20, max(1, $this->bankQuery()->count()));
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:200'],
            'instructions' => ['nullable', 'string', 'max:3000'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'result_visibility' => ['required', Rule::enum(ExamResultVisibility::class)],
            'show_correct_answers' => ['boolean'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:10'],
        ];

        if (! $this->locked) {
            $rules += [
                'starts_at' => ['required', 'date'],
                'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
                'questions_count' => ['required', 'integer', 'min:1', 'max:500'],
                'total_marks' => ['required', 'numeric', 'min:1', 'max:1000'],
                'topics' => ['array'],
                'topics.*' => ['string'],
                'shuffle_options' => ['boolean'],
                'require_fullscreen' => ['boolean'],
                'max_violations' => ['nullable', 'integer', 'min:1', 'max:50'],
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'title.required' => 'عنوان الامتحان مطلوب',
            'starts_at.required' => 'موعد البداية مطلوب',
            'ends_at.required' => 'موعد النهاية مطلوب',
            'ends_at.after' => 'موعد النهاية يجب أن يكون بعد موعد البداية',
            'duration_minutes.min' => 'المدة يجب أن تكون دقيقة على الأقل',
            'questions_count.min' => 'عدد الأسئلة يجب أن يكون سؤالًا واحدًا على الأقل',
            'total_marks.required' => 'الدرجة الكلية مطلوبة',
            'max_violations.min' => 'حد المخالفات يجب أن يكون مخالفة واحدة على الأقل',
            'max_violations.max' => 'حد المخالفات لا يزيد عن 50',
            'max_attempts.required' => 'عدد المحاولات مطلوب',
            'max_attempts.min' => 'عدد المحاولات لا يقل عن محاولة واحدة',
            'max_attempts.max' => 'عدد المحاولات لا يزيد عن 10',
        ];
    }

    public function save(bool $publish = false): void
    {
        $this->validate();

        $starts = Carbon::parse($this->starts_at);
        $ends = Carbon::parse($this->ends_at);
        $existing = $this->examId ? Exam::findOrFail($this->examId) : null;

        if ($this->locked && $existing !== null && $ends->lt($existing->ends_at)) {
            $this->addError('ends_at', 'بعد بدء الطلاب يمكنك تمديد موعد النهاية فقط وليس تقديمه.');

            return;
        }

        if ($this->locked && $existing !== null && $this->max_attempts < $existing->max_attempts) {
            $this->addError('max_attempts', 'بعد بدء الطلاب يمكنك زيادة عدد المحاولات فقط وليس تقليله.');

            return;
        }

        if (! $this->locked) {
            if ($this->duration_minutes > $starts->diffInMinutes($ends)) {
                $this->addError('duration_minutes', 'مدة الامتحان أطول من الفترة المتاحة بين البداية والنهاية.');

                return;
            }

            if ($this->questions_count > $this->eligibleCount()) {
                $this->addError('questions_count', 'عدد الأسئلة أكبر من الأسئلة المفعّلة المتاحة في البنك ('.$this->eligibleCount().').');

                return;
            }
        }

        $willPublish = $publish || ($existing?->isPublished() ?? false);

        if ($willPublish && $ends->isPast()) {
            $this->addError('ends_at', 'موعد النهاية مضى بالفعل.');

            return;
        }

        $term = AcademicTerm::fromKey($this->termKey);
        abort_if($term === null || ! app(CourseAccessService::class)->instructorTeaches($this->instructor(), $this->courseId, $term), 403);

        $attributes = [
            'title' => $this->title,
            'instructions' => $this->instructions ?: null,
            'ends_at' => $ends,
            'result_visibility' => $this->result_visibility,
            'show_correct_answers' => $this->show_correct_answers,
            'max_attempts' => $this->max_attempts,
        ];

        if (! $this->locked) {
            $attributes += [
                'starts_at' => $starts,
                'duration_minutes' => $this->duration_minutes,
                'questions_count' => $this->questions_count,
                'total_marks' => $this->total_marks,
                'topics' => array_values($this->topics) ?: null,
                'shuffle_options' => $this->shuffle_options,
                'require_fullscreen' => $this->require_fullscreen,
                'max_violations' => $this->max_violations === '' ? null : (int) $this->max_violations,
            ];
        }

        if ($publish) {
            $attributes['status'] = ExamStatus::PUBLISHED;
        }

        if ($existing !== null) {
            $existing->update($attributes);
            $saved = $existing;
        } else {
            $saved = Exam::create($attributes + [
                'course_id' => $this->courseId,
                'year_id' => $term->yearId,
                'semester' => $term->semester,
                'instructor_id' => $this->instructor()->id,
                'status' => $publish ? ExamStatus::PUBLISHED : ExamStatus::DRAFT,
            ]);
        }

        app(StudentNotifier::class)->examPublished($saved->fresh());

        session()->flash('success', $publish ? 'تم حفظ الامتحان ونشره للطلاب' : 'تم حفظ الامتحان');
        $this->redirectRoute('instructor.courses.exams', [$this->courseId, 'term' => $this->termKey]);
    }

    private function eligibleCount(): int
    {
        return $this->bankQuery()
            ->whereHas('options', fn ($option) => $option->where('is_correct', true))
            ->when(! empty($this->topics), fn ($query) => $query->whereIn('topic', $this->topics))
            ->count();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<Question>
     */
    private function bankQuery()
    {
        return Question::query()->where('course_id', $this->courseId)->where('is_active', true);
    }

    private function instructor(): Instructor
    {
        return auth('instructor')->user();
    }

    public function render(): View
    {
        $course = Course::find($this->courseId);

        if ($course === null) {
            return view('livewire.instructor.unavailable')->extends('instructor.layouts.platform', ['title' => 'غير متاح'])->section('content');
        }

        return view('livewire.instructor.exam.form', [
            'course' => $course,
            'eligibleCount' => $this->eligibleCount(),
            'bankTotal' => $this->bankQuery()->count(),
            'availableTopics' => $this->bankQuery()->whereNotNull('topic')->selectRaw('topic, count(*) as total')->groupBy('topic')->orderBy('topic')->pluck('total', 'topic'),
            'visibilities' => ExamResultVisibility::options(),
            'isEditing' => $this->examId !== null,
            'isPublished' => $this->examId !== null && (Exam::find($this->examId)?->isPublished() ?? false),
        ])->extends('instructor.layouts.platform', ['title' => $this->examId ? 'تعديل امتحان' : 'امتحان جديد'])->section('content');
    }
}
