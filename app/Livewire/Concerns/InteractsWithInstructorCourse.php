<?php

namespace App\Livewire\Concerns;

use App\Models\Course;
use App\Models\Instructor;
use App\Services\Platform\CourseAccessService;
use App\Support\AcademicTerm;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;

/**
 * Resolves the course + term an instructor page works on, and re-checks the
 * instructor's assignment on every request.
 */
trait InteractsWithInstructorCourse
{
    #[Locked]
    public int $courseId = 0;

    #[Url(as: 'term', except: '')]
    public string $termKey = '';

    public bool $courseAccessible = true;

    protected function bootCourse(int $courseId): bool
    {
        $instructor = $this->instructor();
        $terms = $this->assignedTerms($courseId);
        $term = $terms->first(fn (AcademicTerm $term) => $term->key() === $this->termKey)
            ?? $terms->first(fn (AcademicTerm $term) => $term->equals(AcademicTerm::current()))
            ?? $terms->first();

        if ($term === null || Course::find($courseId) === null) {
            session()->flash('error', 'هذه المادة غير مسندة إليك.');
            $this->redirectRoute('instructor.home');
            $this->courseAccessible = false;

            return false;
        }

        $this->courseId = $courseId;
        $this->termKey = $term->key();

        return app(CourseAccessService::class)->instructorTeaches($instructor, $courseId, $term);
    }

    /**
     * Terms in which the instructor is assigned this course, newest first.
     *
     * @return Collection<int, AcademicTerm>
     */
    protected function assignedTerms(int $courseId): Collection
    {
        $access = app(CourseAccessService::class);
        $instructor = $this->instructor();

        return $access->instructorTerms($instructor)
            ->filter(fn (AcademicTerm $term) => $access->instructorTeaches($instructor, $courseId, $term))
            ->values();
    }

    protected function unavailableView(): \Illuminate\Contracts\View\View
    {
        return view('livewire.instructor.unavailable')->extends('instructor.layouts.platform', ['title' => 'غير متاح'])->section('content');
    }

    protected function term(): AcademicTerm
    {
        $term = AcademicTerm::fromKey($this->termKey);

        abort_if($term === null || ! app(CourseAccessService::class)->instructorTeaches($this->instructor(), $this->courseId, $term), 403);

        return $term;
    }

    protected function course(): Course
    {
        $this->term();

        return Course::findOrFail($this->courseId);
    }

    protected function isCurrentTerm(): bool
    {
        return $this->term()->equals(AcademicTerm::current());
    }

    protected function instructor(): Instructor
    {
        return auth('instructor')->user();
    }

    /**
     * Shared data for the course header partial.
     *
     * @return array<string, mixed>
     */
    protected function courseHeaderData(string $activeTab): array
    {
        $term = $this->term();

        return [
            'course' => $this->course(),
            'term' => $term,
            'terms' => $this->assignedTerms($this->courseId),
            'isCurrentTerm' => $term->equals(AcademicTerm::current()),
            'activeTab' => $activeTab,
        ];
    }
}
