<?php

namespace App\Livewire\Instructor\Course;

use App\Enums\ExamAttemptStatus;
use App\Enums\ExamStatus;
use App\Livewire\Concerns\InteractsWithInstructorCourse;
use App\Models\Exam;
use App\Services\StudentNotifier;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Expression;
use Livewire\Component;

class Exams extends Component
{
    use InteractsWithInstructorCourse;

    public function mount(int $course): void
    {
        $this->bootCourse($course);
    }

    public function togglePublish(int $id): void
    {
        $exam = $this->exam($id);

        if ($exam->isPublished()) {
            if ($exam->attempts()->exists()) {
                $this->dispatch('toast', message: 'لا يمكن إلغاء نشر امتحان بدأه طلاب بالفعل.', type: 'warning');

                return;
            }

            $exam->update(['status' => ExamStatus::DRAFT]);
            $this->dispatch('toast', message: 'تم إلغاء نشر الامتحان', type: 'success');

            return;
        }

        $eligible = $exam->eligibleQuestions()->count();

        if ($eligible < $exam->questions_count) {
            $this->dispatch('toast', message: "بنك الأسئلة يحتوي {$eligible} سؤال مفعّل فقط، والامتحان يحتاج {$exam->questions_count}.", type: 'error');

            return;
        }

        if ($exam->hasEnded()) {
            $this->dispatch('toast', message: 'موعد انتهاء الامتحان مضى، عدّل المواعيد أولًا.', type: 'error');

            return;
        }

        $exam->update(['status' => ExamStatus::PUBLISHED]);
        app(StudentNotifier::class)->examPublished($exam);
        $this->dispatch('toast', message: 'تم نشر الامتحان للطلاب', type: 'success');
    }

    public function delete(int $id): void
    {
        $exam = $this->exam($id);

        if ($exam->attempts()->exists()) {
            $this->dispatch('toast', message: 'لا يمكن حذف امتحان له محاولات طلاب.', type: 'warning');

            return;
        }

        $exam->delete();
        $this->dispatch('toast', message: 'تم حذف الامتحان', type: 'success');
    }

    private function exam(int $id): Exam
    {
        abort_unless($this->isCurrentTerm(), 403);
        $term = $this->term();

        return Exam::query()->where('course_id', $this->courseId)->where('year_id', $term->yearId)->where('semester', $term->semester->value)->whereKey($id)->firstOrFail();
    }

    public function render(): View
    {
        if (! $this->courseAccessible) {
            return $this->unavailableView();
        }

        $term = $this->term();

        $exams = Exam::query()
            ->with('instructor:id,name,title')
            ->where('course_id', $this->courseId)
            ->where('year_id', $term->yearId)
            ->where('semester', $term->semester->value)
            ->withCount([
                'attempts',
                'attempts as solving_count' => fn ($query) => $query->where('status', ExamAttemptStatus::IN_PROGRESS->value),
            ])
            ->withAggregate(
                ['attempts as submitted_count' => fn ($query) => $query->where('status', '!=', ExamAttemptStatus::IN_PROGRESS->value)],
                new Expression('distinct exam_attempts.student_id'),
                'count'
            )
            ->withAvg('attempts', 'score')
            ->orderByDesc('starts_at')
            ->get();

        return view('livewire.instructor.course.exams', [
            ...$this->courseHeaderData('exams'),
            'exams' => $exams,
        ])->extends('instructor.layouts.platform', ['title' => 'امتحانات المادة'])->section('content');
    }
}
