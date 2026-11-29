<?php

namespace App\Livewire\Instructor\Course;

use App\Livewire\Concerns\InteractsWithInstructorCourse;
use App\Models\Announcement;
use App\Models\Instructor;
use App\Services\Platform\CourseAccessService;
use App\Services\StudentNotifier;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * Instructor → course students announcements (in-app + push).
 */
class Announcements extends Component
{
    use InteractsWithInstructorCourse;

    public const MAX_PER_HOUR = 10;

    public string $title = '';

    public string $body = '';

    public function mount(int $course): void
    {
        $this->bootCourse($course);
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'title.required' => 'عنوان الإعلان مطلوب',
            'title.max' => 'العنوان لا يزيد عن 120 حرفًا',
            'body.required' => 'نص الإعلان مطلوب',
            'body.max' => 'نص الإعلان لا يزيد عن 1000 حرف',
        ];
    }

    public function send(StudentNotifier $notifier, CourseAccessService $access): void
    {
        abort_unless($this->isCurrentTerm(), 403);
        $this->validate();

        $limiterKey = 'instructor-announcements:'.$this->instructor()->id;

        if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_PER_HOUR)) {
            $this->dispatch('toast', message: 'أرسلت إعلانات كثيرة خلال ساعة، حاول لاحقًا.', type: 'warning');

            return;
        }

        RateLimiter::hit($limiterKey, 3600);
        $term = $this->term();
        $course = $this->course();

        $announcement = $notifier->announce(
            $this->instructor(),
            $access->courseStudents($course->id, $term),
            'طلاب '.$course->name,
            trim($this->title),
            trim($this->body),
            route('student.courses.show', $course->id),
            $course,
            $term,
        );

        $this->reset(['title', 'body']);
        $this->dispatch('toast', message: "تم إرسال الإعلان إلى {$announcement->recipients_count} طالب", type: 'success');
    }

    public function render(CourseAccessService $access): View
    {
        if (! $this->courseAccessible) {
            return $this->unavailableView();
        }

        $term = $this->term();

        return view('livewire.instructor.course.announcements', [
            ...$this->courseHeaderData('announcements'),
            'announcements' => Announcement::query()
                ->where('course_id', $this->courseId)
                ->where('year_id', $term->yearId)
                ->where('semester', $term->semester->value)
                ->where('sender_type', (new Instructor)->getMorphClass())
                ->with('sender')
                ->latest()
                ->get(),
            'studentsCount' => $access->courseStudents($this->courseId, $term)->count(),
        ])->extends('instructor.layouts.platform', ['title' => 'إعلانات '.$this->course()->name])->section('content');
    }
}
