<?php

namespace App\Livewire\Admin\AcademicAdvisor;

use App\Models\AcademicAdvisor;
use App\Models\Department;
use App\Models\Level;
use App\Models\Specialization;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Livewire\Component;

class Form extends Component
{
    public ?AcademicAdvisor $advisor = null;

    #[Validate('required|string|max:255')]
    public $name = '';

    #[Validate('required|string|max:255|unique:academic_advisors,username')]
    public $username = '';

    public $password = '';

    #[Validate('required|integer|min:0')]
    public $max_students = 50;

    public $assignments = [];

    public $selectedSpecializations = [];

    public $selectedDepartments = [];

    public $selectedLevels = [];

    public function mount(?AcademicAdvisor $advisor = null)
    {
        if ($advisor && $advisor->exists) {
            $this->advisor = $advisor;
            $this->name = $advisor->name;
            $this->username = $advisor->username;
            $this->max_students = $advisor->max_students;

            $this->selectedSpecializations = $advisor->assignments->pluck('specialization_id')->unique()->map(fn ($id) => $id ?? 'all')->toArray();
            $this->selectedDepartments = $advisor->assignments->pluck('department_id')->unique()->map(fn ($id) => $id ?? 'all')->toArray();
            $this->selectedLevels = $advisor->assignments->pluck('level_id')->unique()->map(fn ($id) => $id ?? 'all')->toArray();
        } else {
            $this->selectedSpecializations = [];
            $this->selectedDepartments = [];
            $this->selectedLevels = [];
        }
    }

    #[Computed]
    public function specializations()
    {
        return Specialization::all();
    }

    #[Computed]
    public function availableDepartments()
    {
        if (in_array('all', $this->selectedSpecializations)) {
            return Department::all();
        }

        return Department::whereIn('specialization_id', $this->selectedSpecializations)->get();
    }

    #[Computed]
    public function availableLevels()
    {
        if (in_array('all', $this->selectedDepartments)) {
            return Level::all();
        }

        return Level::whereHas('departments', function ($query) {
            $query->whereIn('departments.id', $this->selectedDepartments);
        })->get();
    }

    public function updatedSelectedSpecializations()
    {
        if (end($this->selectedSpecializations) === 'all') {
            $this->selectedSpecializations = ['all'];
        } elseif (in_array('all', $this->selectedSpecializations)) {
            $this->selectedSpecializations = array_values(array_filter($this->selectedSpecializations, fn ($v) => $v !== 'all'));
        }
        $this->selectedDepartments = [];
        $this->selectedLevels = [];
    }

    public function updatedSelectedDepartments()
    {
        if (end($this->selectedDepartments) === 'all') {
            $this->selectedDepartments = ['all'];
        } elseif (in_array('all', $this->selectedDepartments)) {
            $this->selectedDepartments = array_values(array_filter($this->selectedDepartments, fn ($v) => $v !== 'all'));
        }
        $this->selectedLevels = [];
    }

    public function updatedSelectedLevels()
    {
        if (end($this->selectedLevels) === 'all') {
            $this->selectedLevels = ['all'];
        } elseif (in_array('all', $this->selectedLevels)) {
            $this->selectedLevels = array_values(array_filter($this->selectedLevels, fn ($v) => $v !== 'all'));
        }
    }

    public function save()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|not_regex:/@/|unique:instructors,username|unique:academic_advisors,username,'.($this->advisor?->id ?? 'NULL'),
            'password' => $this->advisor ? 'nullable|string|min:6' : 'required|string|min:6',
            'max_students' => 'required|integer|min:0',
            'selectedSpecializations' => 'required|array|min:1',
            'selectedDepartments' => 'required|array|min:1',
            'selectedLevels' => 'required|array|min:1',
        ], [
            'username.not_regex' => 'اسم المستخدم لا يجب أن يحتوي على @ (علامة @ مخصصة لدخول الإدارة بالبريد الإلكتروني)',
            'username.unique' => 'اسم المستخدم مستخدم من قبل لمرشد أكاديمي أو عضو هيئة تدريس',
        ]);

        $advisor = $this->advisor ?? new AcademicAdvisor;
        $advisor->fill([
            'name' => $this->name,
            'username' => $this->username,
            'max_students' => $this->max_students,
        ]);

        if ($this->password) {
            $advisor->password = \Illuminate\Support\Facades\Hash::make($this->password);
        }

        $advisor->save();

        $advisor->assignments()->delete();

        $specializations = in_array('all', $this->selectedSpecializations) ? [null] : $this->selectedSpecializations;
        $departments = in_array('all', $this->selectedDepartments) ? [null] : $this->selectedDepartments;
        $levels = in_array('all', $this->selectedLevels) ? [null] : $this->selectedLevels;

        foreach ($specializations as $deptId) {
            foreach ($departments as $sectId) {
                foreach ($levels as $lvlId) {
                    $advisor->assignments()->create([
                        'specialization_id' => $deptId,
                        'department_id' => $sectId,
                        'level_id' => $lvlId,
                    ]);
                }
            }
        }

        session()->flash('success', 'تم حفظ المرشد الأكاديمي بنجاح');

        return redirect()->route('academic-advisors.index');
    }

    public function render()
    {
        return view('livewire.admin.academic-advisor.form');
    }
}
