<?php

namespace App\Livewire\Admin\Student;

use App\Models\CertificateType;
use App\Models\Department;
use App\Models\Level;
use App\Models\Nationality;
use App\Models\Specialization;
use App\Models\Student;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * @property-read \Illuminate\Database\Eloquent\Collection $specializations
 * @property-read \Illuminate\Database\Eloquent\Collection $departments
 * @property-read \Illuminate\Database\Eloquent\Collection $levels
 * @property-read \Illuminate\Database\Eloquent\Collection $nationalities
 * @property-read \Illuminate\Database\Eloquent\Collection $certificateTypes
 * @property-read \Illuminate\Database\Eloquent\Collection $academicAdvisors
 */
class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public $search = '';

    #[Url(except: 10)]
    public $perPage = 10;

    #[Url(except: '')]
    public $specialization_id = '';

    #[Url(except: '')]
    public $department_id = '';

    #[Url(except: '')]
    public $level_id = '';

    #[Url(except: '')]
    public $gender = '';

    #[Url(except: '')]
    public $nationality_id = '';

    #[Url(except: '')]
    public $certificate_type_id = '';

    #[Url(except: '')]
    public $application_category = '';

    #[Url(except: '')]
    public $status = '';

    #[Url(except: '')]
    public $study_status = '';

    #[Url(except: '')]
    public $academic_advisor_id = '';

    public string $sortField = 'created_at';

    public string $sortDirection = 'desc';

    public const DEFAULT_COLUMNS = ['name', 'username', 'national_id', 'score', 'status'];

    public const SORTABLE_COLUMNS = ['name', 'username', 'score', 'created_at'];

    /** @var array<string, string> */
    protected const TOGGLE_PERMISSIONS = [
        'is_foreign' => 'students.toggle_is_foreign',
        'military_education_passed' => 'students.toggle_military',
    ];

    /** @var array<int, string> */
    public array $selectedColumns = self::DEFAULT_COLUMNS;

    public $showFilters = false;

    public function mount()
    {
        if (session()->has('student_columns')) {
            $this->selectedColumns = session('student_columns');
        }
    }

    public function updatedSelectedColumns()
    {
        session(['student_columns' => $this->selectedColumns]);
    }

    /**
     * Columns the viewer is allowed to see, in catalog order.
     *
     * @return array<int, array{key: string, label: string}>
     */
    #[Computed]
    public function allowedColumns(): array
    {
        $user = auth()->user();

        return collect(config('permissions.students.columns'))
            ->filter(fn (string $label, string $key) => $user->can("students.column.{$key}"))
            ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
            ->values()
            ->all();
    }

    /**
     * Columns actually rendered: the viewer's choice (or the defaults when they may
     * not choose), limited to what they are allowed to see.
     *
     * @return array<int, string>
     */
    protected function visibleColumnKeys(): array
    {
        $allowed = array_column($this->allowedColumns, 'key');
        $chosen = auth()->user()->can('students.choose_columns') ? $this->selectedColumns : self::DEFAULT_COLUMNS;
        $visible = array_values(array_intersect($chosen, $allowed));

        return $visible ?: array_slice($allowed, 0, count(self::DEFAULT_COLUMNS));
    }

    public function toggleFilters(): void
    {
        abort_unless(auth()->user()->can('students.filter'), 403);

        $this->showFilters = ! $this->showFilters;
    }

    public function resetFilters(): void
    {
        $this->reset([
            'search',
            'specialization_id',
            'department_id',
            'level_id',
            'gender',
            'nationality_id',
            'certificate_type_id',
            'application_category',
            'status',
            'study_status',
            'academic_advisor_id',
        ]);
        $this->resetPage();
    }

    public function updated($property): void
    {
        if (in_array($property, [
            'search', 'perPage', 'specialization_id', 'department_id', 'level_id',
            'gender', 'nationality_id', 'certificate_type_id',
            'application_category', 'status', 'study_status', 'academic_advisor_id',
        ])) {
            $this->resetPage();
        }
    }

    #[Computed]
    public function specializations()
    {
        return Specialization::all();
    }

    #[Computed]
    public function departments()
    {
        return $this->specialization_id ? Department::where('specialization_id', $this->specialization_id)->get() : Department::all();
    }

    #[Computed]
    public function levels()
    {
        return Level::all();
    }

    #[Computed]
    public function nationalities()
    {
        return Nationality::all();
    }

    #[Computed]
    public function certificateTypes()
    {
        return CertificateType::all();
    }

    #[Computed]
    public function academicAdvisors()
    {
        return \App\Models\AcademicAdvisor::all();
    }

    public function render()
    {
        if (! auth()->user()->can('students.filter')) {
            $this->reset([
                'specialization_id', 'department_id', 'level_id', 'gender', 'nationality_id',
                'certificate_type_id', 'application_category', 'status', 'study_status',
                'academic_advisor_id', 'showFilters',
            ]);
        }

        $students = Student::query()
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('username', 'like', '%'.$this->search.'%')
                        ->orWhere('national_id', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%')
                        ->orWhere('phone', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->specialization_id, function ($query) {
                $query->whereHas('department', function ($q) {
                    $q->where('specialization_id', $this->specialization_id);
                });
            })
            ->when($this->department_id, function ($query) {
                $query->where('department_id', $this->department_id);
            })
            ->when($this->level_id, function ($query) {
                $query->where('level_id', $this->level_id);
            })
            ->when($this->gender, function ($query) {
                $query->where('gender', $this->gender);
            })
            ->when($this->nationality_id, function ($query) {
                $query->where('nationality_id', $this->nationality_id);
            })
            ->when($this->certificate_type_id, function ($query) {
                $query->where('certificate_type_id', $this->certificate_type_id);
            })
            ->when($this->application_category, function ($query) {
                $query->where('application_category', $this->application_category);
            })
            ->when($this->status, function ($query) {
                $query->where('status', $this->status);
            })
            ->when($this->study_status, function ($query) {
                $query->where('study_status', $this->study_status);
            })
            ->when($this->academic_advisor_id, function ($query) {
                $query->where('academic_advisor_id', $this->academic_advisor_id);
            })
            ->with(['level', 'department.specialization', 'academicAdvisor', 'country', 'city', 'nationality', 'certificateType', 'scores.requirement', 'year'])
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.admin.student.index', [
            'students' => $students,
            'visibleColumns' => $this->visibleColumnKeys(),
        ]);
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, self::SORTABLE_COLUMNS, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function toggleBoolean(int $id, string $column): void
    {
        if (! array_key_exists($column, self::TOGGLE_PERMISSIONS)) {
            return;
        }

        abort_unless(auth()->user()->can(self::TOGGLE_PERMISSIONS[$column]), 403);

        $student = Student::findOrFail($id);
        $student->update([$column => ! $student->{$column}]);

        $this->dispatch('toast', ['message' => 'تم التحديث بنجاح', 'type' => 'success']);
    }

    public function delete($id): void
    {
        abort_unless(auth()->user()->can('students.delete'), 403);

        $student = Student::findOrFail($id);
        if ($student->academicAdvisor) {
            $student->academicAdvisor->decrement('current_students');
        }
        $student->delete();
        $this->dispatch('toast', ['message' => 'تم حذف الطالب بنجاح', 'type' => 'success']);
    }
}
