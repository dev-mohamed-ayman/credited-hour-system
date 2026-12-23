<?php

namespace App\Livewire\Admin\Instructor;

use App\Enums\InstructorTitle;
use App\Models\Course;
use App\Models\CourseInstructor;
use App\Models\Instructor;
use App\Support\AcademicTerm;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Form extends Component
{
    public ?Instructor $instructor = null;

    public string $name = '';

    public string $username = '';

    public string $title = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public bool $is_active = true;

    public string $termKey = '';

    /**
     * @var list<int|string>
     */
    public array $courseIds = [];

    public string $courseSearch = '';

    public function mount(?Instructor $instructor = null): void
    {
        abort_unless(auth()->user()->can($instructor?->exists ? 'instructors.edit' : 'instructors.create'), 403);

        $this->termKey = AcademicTerm::current()?->key() ?? (array_key_first(AcademicTerm::options()) ?? '');

        if ($instructor?->exists) {
            $this->instructor = $instructor;
            $this->fill($instructor->only(['name', 'username', 'is_active']));
            $this->title = $instructor->title?->value ?? '';
            $this->email = (string) $instructor->email;
            $this->phone = (string) $instructor->phone;
        }

        $this->loadTermCourses();
    }

    public function updatedTermKey(): void
    {
        $this->loadTermCourses();
    }

    private function loadTermCourses(): void
    {
        $term = AcademicTerm::fromKey($this->termKey);

        $this->courseIds = ($this->instructor && $term)
            ? CourseInstructor::query()
                ->where('instructor_id', $this->instructor->id)
                ->where('year_id', $term->yearId)
                ->where('semester', $term->semester->value)
                ->pluck('course_id')
                ->map(fn ($id) => (string) $id)
                ->all()
            : [];
    }

    /**
     * @return Collection<int, Course>
     */
    #[Computed]
    public function courses(): Collection
    {
        return Course::query()
            ->with('specialization:id,name', 'level:id,name')
            ->where('is_active', true)
            ->when($this->courseSearch, fn ($query) => $query->where(fn ($inner) => $inner
                ->where('name', 'like', "%{$this->courseSearch}%")
                ->orWhere('code', 'like', "%{$this->courseSearch}%")))
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'specialization_id', 'level_id', 'semester']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('instructors', 'username')->ignore($this->instructor?->id), Rule::unique('academic_advisors', 'username')],
            'title' => ['required', Rule::enum(InstructorTitle::class)],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => [$this->instructor ? 'nullable' : 'required', 'string', 'min:8'],
            'is_active' => ['boolean'],
            'termKey' => ['required', 'string'],
            'courseIds' => ['array'],
            'courseIds.*' => ['integer', 'exists:courses,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'name.required' => 'الاسم مطلوب',
            'username.required' => 'اسم المستخدم مطلوب',
            'username.unique' => 'اسم المستخدم مستخدم من قبل لعضو هيئة تدريس أو مرشد أكاديمي',
            'username.regex' => 'اسم المستخدم يقبل الحروف الإنجليزية والأرقام والنقطة و - و _ فقط',
            'title.required' => 'الدرجة العلمية مطلوبة',
            'email.email' => 'البريد الإلكتروني غير صحيح',
            'password.required' => 'كلمة المرور مطلوبة',
            'password.min' => 'كلمة المرور يجب ألا تقل عن 8 أحرف',
        ];
    }

    public function save(): void
    {
        $this->validate();

        $term = AcademicTerm::fromKey($this->termKey);

        if ($term === null) {
            $this->addError('termKey', 'اختر ترمًا صحيحًا');

            return;
        }

        DB::transaction(function () use ($term) {
            $instructor = $this->instructor ?? new Instructor;
            $instructor->fill([
                'name' => $this->name,
                'username' => $this->username,
                'title' => $this->title,
                'email' => $this->email ?: null,
                'phone' => $this->phone ?: null,
                'is_active' => $this->is_active,
            ]);

            if ($this->password !== '') {
                $instructor->password = $this->password;
            }

            $instructor->save();

            if (auth()->user()->can('instructors.assign_courses')) {
                $this->syncTermCourses($instructor, $term);
            }

            $this->instructor = $instructor;
        });

        session()->flash('success', 'تم حفظ بيانات عضو هيئة التدريس');

        $this->redirect(route('instructors.index'));
    }

    private function syncTermCourses(Instructor $instructor, AcademicTerm $term): void
    {
        $selected = collect($this->courseIds)->map(fn ($id) => (int) $id)->unique();

        CourseInstructor::query()
            ->where('instructor_id', $instructor->id)
            ->where('year_id', $term->yearId)
            ->where('semester', $term->semester->value)
            ->whereNotIn('course_id', $selected)
            ->delete();

        foreach ($selected as $courseId) {
            CourseInstructor::firstOrCreate([
                'course_id' => $courseId,
                'instructor_id' => $instructor->id,
                'year_id' => $term->yearId,
                'semester' => $term->semester->value,
            ]);
        }
    }

    public function render(): View
    {
        return view('livewire.admin.instructor.form', [
            'titles' => InstructorTitle::options(),
            'terms' => AcademicTerm::options(),
        ])->extends('admin.layouts.app')->section('content');
    }
}
