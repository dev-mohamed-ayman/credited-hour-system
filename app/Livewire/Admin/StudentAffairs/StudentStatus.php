<?php

namespace App\Livewire\Admin\StudentAffairs;

use App\Models\Student;
use App\Services\GpaCalculator;
use App\Support\PermissionCatalog;
use Livewire\Component;

class StudentStatus extends Component
{
    public $searchQuery;

    public $selectedStudentId;

    public $student;

    public $showScores = false;

    public function searchStudent()
    {
        $this->validate([
            'searchQuery' => 'required|string',
        ]);

        $this->student = Student::where('username', 'like', '%'.$this->searchQuery.'%')
            ->orWhere('name', 'like', '%'.$this->searchQuery.'%')
            ->with([
                'level',
                'department',
                'department.specialization',
                'year',
                'registrations' => function ($q) {
                    $q->orderByDesc('year_id')
                        ->orderByDesc('semester')
                        ->with([
                            'year',
                            'courses' => function ($qc) {
                                $qc->with(['course', 'grade']);
                            },
                        ]);
                },
            ])
            ->first();

        if (! $this->student) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'لم يتم العثور على طالب بهذا الاسم أو الكود',
            ]);

            return;
        }

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'تم العثور على الطالب بنجاح',
        ]);
    }

    public function selectStudent($studentId)
    {
        $this->student = Student::with([
            'level',
            'department',
            'department.specialization',
            'year',
            'registrations' => function ($q) {
                $q->orderByDesc('year_id')
                    ->orderByDesc('semester')
                    ->with([
                        'year',
                        'courses' => function ($qc) {
                            $qc->with(['course', 'grade']);
                        },
                    ]);
            },
        ])->find($studentId);

        if (! $this->student) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'لم يتم العثور على الطالب',
            ]);

            return;
        }
    }

    public function clearSearch()
    {
        $this->searchQuery = '';
        $this->student = null;
        $this->showScores = false;
    }

    public function calculateGPA($courses): array
    {
        return app(GpaCalculator::class)->forCourses($courses);
    }

    public function render()
    {
        abort_unless(auth()->user()->can('student_status.view'), 403);

        $recentStudents = collect();
        if (empty($this->student) && strlen($this->searchQuery) >= 2) {
            $recentStudents = Student::where('username', 'like', '%'.$this->searchQuery.'%')
                ->orWhere('name', 'like', '%'.$this->searchQuery.'%')
                ->limit(10)
                ->get();
        }

        return view('livewire.admin.student-affairs.student-status', [
            'recentStudents' => $recentStudents,
            'statusSections' => PermissionCatalog::visibleSections('student_status'),
            'statusColumns' => PermissionCatalog::visibleColumns('student_status'),
        ])->extends('admin.layouts.app')->section('content');
    }
}
