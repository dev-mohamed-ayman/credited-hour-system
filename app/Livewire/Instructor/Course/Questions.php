<?php

namespace App\Livewire\Instructor\Course;

use App\Enums\QuestionType;
use App\Livewire\Concerns\InteractsWithInstructorCourse;
use App\Models\Question;
use App\Services\Platform\QuestionBankService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Questions extends Component
{
    use InteractsWithInstructorCourse, WithFileUploads, WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $topicFilter = '';

    #[Url(except: '')]
    public string $statusFilter = '';

    public bool $showForm = false;

    #[Locked]
    public ?int $editingId = null;

    public string $type = 'single_choice';

    public string $body = '';

    public string $topic = '';

    /**
     * @var list<string>
     */
    public array $options = ['', '', '', ''];

    public int $correct = 0;

    public bool $keepOpen = false;

    public bool $showImport = false;

    public ?TemporaryUploadedFile $sheet = null;

    /**
     * @var array{created: int, errors: list<string>}|null
     */
    public ?array $importReport = null;

    public function mount(int $course): void
    {
        $this->bootCourse($course);
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'topicFilter', 'statusFilter'], true)) {
            $this->resetPage();
        }
    }

    public function updatedType(): void
    {
        $this->correct = 0;
    }

    public function create(): void
    {
        $this->ensureEditable();
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->ensureEditable();
        $question = $this->question($id)->load('options');

        $this->resetValidation();
        $this->editingId = $question->id;
        $this->type = $question->type->value;
        $this->body = $question->body;
        $this->topic = (string) $question->topic;
        $this->options = $question->type === QuestionType::TRUE_FALSE
            ? ['', '', '', '']
            : $question->options->pluck('body')->pad(2, '')->all();
        $this->correct = max(0, (int) $question->options->search(fn ($option) => $option->is_correct));
        $this->showForm = true;
    }

    public function addOption(): void
    {
        if (count($this->options) < QuestionBankService::MAX_OPTIONS) {
            $this->options[] = '';
        }
    }

    public function removeOption(int $index): void
    {
        if (count($this->options) <= 2) {
            return;
        }

        unset($this->options[$index]);
        $this->options = array_values($this->options);

        if ($this->correct === $index) {
            $this->correct = 0;
        } elseif ($this->correct > $index) {
            $this->correct--;
        }
    }

    public function save(QuestionBankService $bank): void
    {
        $this->ensureEditable();
        $isTrueFalse = $this->type === QuestionType::TRUE_FALSE->value;

        $this->validate([
            'type' => ['required', Rule::enum(QuestionType::class)],
            'body' => ['required', 'string', 'max:3000'],
            'topic' => ['nullable', 'string', 'max:120'],
            'options' => $isTrueFalse ? ['array'] : ['array', 'min:2', 'max:'.QuestionBankService::MAX_OPTIONS],
            'options.*' => $isTrueFalse ? ['nullable'] : ['required', 'string', 'max:1000', 'distinct'],
            'correct' => ['required', 'integer', 'min:0', 'max:'.($isTrueFalse ? 1 : count($this->options) - 1)],
        ], [
            'body.required' => 'نص السؤال مطلوب',
            'options.*.required' => 'كل الاختيارات مطلوبة (احذف الفارغ منها)',
            'options.*.distinct' => 'لا يمكن تكرار نفس الاختيار',
            'correct.*' => 'حدد الإجابة الصحيحة',
        ]);

        $type = QuestionType::from($this->type);
        $options = array_values(array_map('trim', $this->options));

        if ($this->editingId) {
            $bank->update($this->question($this->editingId), $type, $this->body, $this->topic, $options, $this->correct);
            $message = 'تم تحديث السؤال';
        } else {
            $bank->create($this->course(), $this->instructor(), $type, $this->body, $this->topic, $options, $this->correct);
            $message = 'تمت إضافة السؤال للبنك';
        }

        $this->dispatch('toast', message: $message, type: 'success');

        if ($this->keepOpen && ! $this->editingId) {
            $topic = $this->topic;
            $type = $this->type;
            $this->resetForm();
            $this->topic = $topic;
            $this->type = $type;

            return;
        }

        $this->resetForm();
        $this->showForm = false;
    }

    public function toggleActive(int $id): void
    {
        $this->ensureEditable();
        $question = $this->question($id);
        $question->update(['is_active' => ! $question->is_active]);
    }

    public function delete(int $id): void
    {
        $this->ensureEditable();
        $this->question($id)->delete();
        $this->dispatch('toast', message: 'تم حذف السؤال', type: 'success');
    }

    public function import(QuestionBankService $bank): void
    {
        $this->ensureEditable();

        $this->validate(['sheet' => ['required', 'file', 'extensions:xlsx,csv', 'max:5120']], [
            'sheet.required' => 'اختر ملف Excel',
            'sheet.extensions' => 'الملف يجب أن يكون xlsx أو csv',
            'sheet.max' => 'حجم الملف كبير جدًا',
        ]);

        try {
            $this->importReport = $bank->import($this->course(), $this->instructor(), $this->sheet->getRealPath(), $this->sheet->getClientOriginalExtension());
        } catch (\RuntimeException $exception) {
            $this->addError('sheet', $exception->getMessage());

            return;
        }

        $this->sheet = null;

        if ($this->importReport['created'] > 0) {
            $this->dispatch('toast', message: "تم استيراد {$this->importReport['created']} سؤال", type: 'success');
        }
    }

    public function closeImport(): void
    {
        $this->reset(['showImport', 'sheet', 'importReport']);
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->reset(['editingId', 'body', 'correct']);
        $this->type = QuestionType::SINGLE_CHOICE->value;
        $this->options = ['', '', '', ''];
    }

    private function question(int $id): Question
    {
        return Question::query()->where('course_id', $this->courseId)->whereKey($id)->firstOrFail();
    }

    private function ensureEditable(): void
    {
        abort_unless($this->isCurrentTerm(), 403, 'لا يمكن تعديل بنك الأسئلة من ترم سابق.');
    }

    public function render(): View
    {
        if (! $this->courseAccessible) {
            return $this->unavailableView();
        }

        $base = Question::query()->where('course_id', $this->courseId);

        $questions = (clone $base)
            ->with('options')
            ->when($this->search, fn ($query) => $query->where('body', 'like', "%{$this->search}%"))
            ->when($this->topicFilter !== '', fn ($query) => $this->topicFilter === '__none' ? $query->whereNull('topic') : $query->where('topic', $this->topicFilter))
            ->when($this->statusFilter !== '', fn ($query) => $query->where('is_active', $this->statusFilter === 'active'))
            ->latest()
            ->paginate(15);

        return view('livewire.instructor.course.questions', [
            ...$this->courseHeaderData('questions'),
            'questions' => $questions,
            'totalCount' => (clone $base)->count(),
            'activeCount' => (clone $base)->where('is_active', true)->count(),
            'topics' => (clone $base)->whereNotNull('topic')->selectRaw('topic, count(*) as total')->groupBy('topic')->orderBy('topic')->pluck('total', 'topic'),
            'types' => QuestionType::cases(),
        ])->extends('instructor.layouts.platform', ['title' => 'بنك الأسئلة'])->section('content');
    }
}
