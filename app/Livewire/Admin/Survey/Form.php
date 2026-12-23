<?php

namespace App\Livewire\Admin\Survey;

use App\Enums\SurveyQuestionType;
use App\Models\Course;
use App\Models\Level;
use App\Models\Specialization;
use App\Models\Survey;
use App\Support\AcademicTerm;
use App\Support\CourseSemesterMapper;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Form extends Component
{
    #[Locked]
    public ?int $surveyId = null;

    #[Locked]
    public bool $locked = false;

    public string $title = '';

    public string $description = '';

    public string $termKey = '';

    public string $starts_at = '';

    public string $ends_at = '';

    public bool $is_active = false;

    public bool $show_results_to_instructors = false;

    /**
     * @var list<int|string>
     */
    public array $courseIds = [];

    public string $courseSearch = '';

    public string $specialization_id = '';

    public string $level_id = '';

    /**
     * @var list<array{type: string, body: string, options: list<string>, is_required: bool}>
     */
    public array $questions = [];

    public function mount(?Survey $survey = null): void
    {
        abort_unless(auth()->user()->can($survey?->exists ? 'surveys.edit' : 'surveys.create'), 403);

        $this->termKey = AcademicTerm::current()?->key() ?? (array_key_first(AcademicTerm::options()) ?? '');

        if ($survey?->exists) {
            $this->surveyId = $survey->id;
            $this->locked = $survey->isLocked();
            $this->title = $survey->title;
            $this->description = (string) $survey->description;
            $this->termKey = $survey->year_id.':'.$survey->semester->value;
            $this->starts_at = $survey->starts_at?->format('Y-m-d\TH:i') ?? '';
            $this->ends_at = $survey->ends_at?->format('Y-m-d\TH:i') ?? '';
            $this->is_active = (bool) $survey->is_active;
            $this->show_results_to_instructors = (bool) $survey->show_results_to_instructors;
            $this->courseIds = $survey->courses()->pluck('courses.id')->map(fn ($id) => (string) $id)->all();
            $this->questions = $survey->questions()->get()->map(fn ($question) => [
                'type' => $question->type->value,
                'body' => $question->body,
                'options' => $question->options ?? [],
                'is_required' => $question->is_required,
            ])->all();

            return;
        }

        $this->title = 'تقييم المادة وعضو هيئة التدريس';
        $this->addTemplate();
    }

    public function addQuestion(string $type = 'rating'): void
    {
        if ($this->locked) {
            return;
        }

        $this->questions[] = [
            'type' => SurveyQuestionType::tryFrom($type)?->value ?? SurveyQuestionType::RATING->value,
            'body' => '',
            'options' => $type === SurveyQuestionType::CHOICE->value ? ['', ''] : [],
            'is_required' => $type !== SurveyQuestionType::TEXT->value,
        ];
    }

    /**
     * Ready-made course-evaluation questions.
     */
    public function addTemplate(): void
    {
        if ($this->locked) {
            return;
        }

        $ratings = [
            'وضوح شرح عضو هيئة التدريس للمادة',
            'التزام عضو هيئة التدريس بمواعيد المحاضرات',
            'مدى فائدة المحتوى والملفات المرفوعة على المنصة',
            'تنظيم المادة وتسلسل موضوعاتها',
            'عدالة التقييم والامتحانات',
        ];

        foreach ($ratings as $body) {
            $this->questions[] = ['type' => 'rating', 'body' => $body, 'options' => [], 'is_required' => true];
        }

        $this->questions[] = ['type' => 'choice', 'body' => 'مستوى صعوبة المادة بالنسبة لك', 'options' => ['سهلة', 'متوسطة', 'صعبة'], 'is_required' => true];
        $this->questions[] = ['type' => 'text', 'body' => 'اقتراحات لتحسين المادة', 'options' => [], 'is_required' => false];
    }

    public function removeQuestion(int $index): void
    {
        if ($this->locked) {
            return;
        }

        unset($this->questions[$index]);
        $this->questions = array_values($this->questions);
    }

    public function moveQuestion(int $index, int $direction): void
    {
        $target = $index + $direction;

        if ($this->locked || ! isset($this->questions[$index], $this->questions[$target])) {
            return;
        }

        [$this->questions[$index], $this->questions[$target]] = [$this->questions[$target], $this->questions[$index]];
    }

    public function addOption(int $index): void
    {
        if (! $this->locked && count($this->questions[$index]['options'] ?? []) < 10) {
            $this->questions[$index]['options'][] = '';
        }
    }

    public function removeOption(int $index, int $optionIndex): void
    {
        if ($this->locked || count($this->questions[$index]['options'] ?? []) <= 2) {
            return;
        }

        unset($this->questions[$index]['options'][$optionIndex]);
        $this->questions[$index]['options'] = array_values($this->questions[$index]['options']);
    }

    public function updatedQuestions(mixed $value, string $key): void
    {
        if (str_ends_with($key, '.type')) {
            $index = (int) explode('.', $key)[0];

            if ($value === SurveyQuestionType::CHOICE->value && count($this->questions[$index]['options'] ?? []) < 2) {
                $this->questions[$index]['options'] = ['', ''];
            }
        }
    }

    public function selectFiltered(): void
    {
        $this->courseIds = collect($this->courseIds)->merge($this->filteredCourses()->pluck('id')->map(fn ($id) => (string) $id))->unique()->values()->all();
    }

    public function clearCourses(): void
    {
        $this->courseIds = [];
    }

    /**
     * @return Collection<int, Course>
     */
    private function filteredCourses(): Collection
    {
        $term = AcademicTerm::fromKey($this->termKey);

        return Course::query()
            ->with('specialization:id,name', 'level:id,name')
            ->where('is_active', true)
            ->when($term, fn ($query) => $query->where('semester', CourseSemesterMapper::toArabic($term->semester)))
            ->when($this->specialization_id, fn ($query) => $query->where('specialization_id', $this->specialization_id))
            ->when($this->level_id, fn ($query) => $query->where('level_id', $this->level_id))
            ->when($this->courseSearch, fn ($query) => $query->where(fn ($inner) => $inner->where('name', 'like', "%{$this->courseSearch}%")->orWhere('code', 'like', "%{$this->courseSearch}%")))
            ->orderBy('code')
            ->get();
    }

    public function save(): void
    {
        $rules = [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'termKey' => ['required', 'string'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'courseIds' => ['array'],
            'courseIds.*' => ['integer', 'exists:courses,id'],
        ];

        if (! $this->locked) {
            $rules += [
                'questions' => ['array', 'min:1', 'max:50'],
                'questions.*.type' => ['required', Rule::enum(SurveyQuestionType::class)],
                'questions.*.body' => ['required', 'string', 'max:500'],
                'questions.*.is_required' => ['boolean'],
            ];

            foreach ($this->questions as $index => $question) {
                if (($question['type'] ?? null) === SurveyQuestionType::CHOICE->value) {
                    $rules["questions.{$index}.options"] = ['array', 'min:2', 'max:10'];
                    $rules["questions.{$index}.options.*"] = ['required', 'string', 'max:200', 'distinct'];
                }
            }
        }

        $this->validate($rules, [
            'title.required' => 'عنوان الاستبيان مطلوب',
            'ends_at.after' => 'موعد الانتهاء يجب أن يكون بعد موعد البدء',
            'questions.min' => 'أضف سؤالًا واحدًا على الأقل',
            'questions.*.body.required' => 'نص السؤال مطلوب',
            'questions.*.options.*.required' => 'كل الاختيارات مطلوبة',
            'questions.*.options.*.distinct' => 'لا يمكن تكرار نفس الاختيار',
            'questions.*.options.min' => 'أضف اختيارين على الأقل',
        ]);

        $term = AcademicTerm::fromKey($this->termKey);

        if ($term === null) {
            $this->addError('termKey', 'اختر ترمًا صحيحًا');

            return;
        }

        if ($this->is_active && $this->courseIds === []) {
            $this->addError('courseIds', 'حدد مادة واحدة على الأقل لتفعيل الاستبيان');

            return;
        }

        DB::transaction(function () use ($term) {
            $survey = $this->surveyId ? Survey::findOrFail($this->surveyId) : new Survey(['created_by' => auth()->id()]);

            $survey->fill([
                'title' => $this->title,
                'description' => $this->description ?: null,
                'starts_at' => $this->starts_at ? Carbon::parse($this->starts_at) : null,
                'ends_at' => $this->ends_at ? Carbon::parse($this->ends_at) : null,
                'is_active' => $this->is_active,
                'show_results_to_instructors' => $this->show_results_to_instructors,
            ]);

            if (! $this->locked) {
                $survey->fill(['year_id' => $term->yearId, 'semester' => $term->semester]);
            }

            $survey->save();

            $courseIds = collect($this->courseIds)->map(fn ($id) => (int) $id)->unique();

            if ($this->locked) {
                $courseIds = $courseIds->merge($survey->responses()->distinct()->pluck('course_id'))->unique();
            }

            $survey->courses()->sync($courseIds->all());

            if (! $this->locked) {
                $survey->questions()->delete();

                foreach (array_values($this->questions) as $order => $question) {
                    $survey->questions()->create([
                        'type' => $question['type'],
                        'body' => trim($question['body']),
                        'options' => $question['type'] === SurveyQuestionType::CHOICE->value ? array_values(array_map('trim', $question['options'])) : null,
                        'is_required' => (bool) $question['is_required'],
                        'sort_order' => $order + 1,
                    ]);
                }
            }
        });

        session()->flash('success', 'تم حفظ الاستبيان');
        $this->redirectRoute('surveys.index', ['term' => $term->key()]);
    }

    public function render(): View
    {
        return view('livewire.admin.survey.form', [
            'terms' => AcademicTerm::options(),
            'types' => SurveyQuestionType::options(),
            'courses' => $this->filteredCourses(),
            'selectedCourses' => Course::whereIn('id', $this->courseIds)->orderBy('code')->get(['id', 'code', 'name']),
            'specializations' => Specialization::orderBy('name')->get(['id', 'name']),
            'levels' => Level::orderBy('id')->get(['id', 'name']),
        ])->extends('admin.layouts.app')->section('content');
    }
}
