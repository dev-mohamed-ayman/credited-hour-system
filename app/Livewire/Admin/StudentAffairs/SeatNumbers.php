<?php

namespace App\Livewire\Admin\StudentAffairs;

use App\Exceptions\ExamScheduleException;
use App\Models\Department;
use App\Models\ExamCommitteeStudent;
use App\Models\Level;
use App\Models\Specialization;
use App\Models\Student;
use App\Models\Year;
use App\Services\ExamScheduleService;
use Livewire\Component;

class SeatNumbers extends Component
{
    public $specialization_id = '';

    public $department_id = '';

    public $level_id = '';

    public $study_status = '';

    public $start_seat_number = '';

    public $specializations = [];

    public $departments = [];

    public $levels = [];

    protected $rules = [
        'specialization_id' => 'required',
        'department_id' => 'required',
        'level_id' => 'required',
        'study_status' => 'nullable',
        'start_seat_number' => 'required|numeric|min:1',
    ];

    public function mount()
    {
        $this->specializations = Specialization::all();
        $this->levels = Level::all();
    }

    public function updatedSpecializationId($value)
    {
        $this->departments = Department::where('specialization_id', $value)->get();
        $this->department_id = '';
    }

    public function getCurrentYearProperty(): ?Year
    {
        return Year::current();
    }

    public function getLastSeatNumberProperty(): ?int
    {
        $year = $this->currentYear;

        return ExamCommitteeStudent::query()
            ->forTerm($year, $year?->getCurrentSemester())
            ->max('seat_number');
    }

    public function generate(ExamScheduleService $examScheduleService)
    {
        abort_unless(auth()->user()->can('seat_numbers.generate'), 403);

        $this->validate();

        $year = $this->currentYear;
        $semester = $year?->getCurrentSemester();

        if ($semester === null) {
            $this->dispatch('toast', message: 'لا يوجد ترم حالي مفتوح.', type: 'error');

            return;
        }

        $query = Student::where('department_id', $this->department_id)
            ->where('level_id', $this->level_id);

        if (! empty($this->study_status)) {
            $query->where('study_status', $this->study_status);
        }

        $students = $query->orderBy('name', 'asc')->get();

        if ($students->isEmpty()) {
            $this->dispatch('toast', message: 'لا يوجد طلاب مطابقين لهذه الشروط.', type: 'warning');

            return;
        }

        try {
            $result = $examScheduleService->numberSeats($year, $semester, $students, (int) $this->start_seat_number);
        } catch (ExamScheduleException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');

            return;
        }

        if ($result['numbered'] === 0) {
            $this->dispatch('toast', message: 'لا يوجد طلاب من هؤلاء في أي لجنة امتحانات للترم الحالي — أضفهم للجان أولاً.', type: 'warning');

            return;
        }

        $message = 'تم إنشاء أرقام الجلوس لعدد '.$result['numbered'].' طالب بنجاح.';

        if ($result['skipped'] > 0) {
            $message .= ' ('.$result['skipped'].' طالب ليسوا في أي لجنة للترم الحالي)';
        }

        $this->dispatch('toast', message: $message, type: 'success');
        $this->start_seat_number = '';
    }

    public function render()
    {
        abort_unless(auth()->user()->can('seat_numbers.view'), 403);

        return view('livewire.admin.student-affairs.seat-numbers')
            ->extends('admin.layouts.app')
            ->section('content');
    }
}
