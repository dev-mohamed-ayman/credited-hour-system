<?php

namespace App\Livewire\Student\Platform;

use App\Models\Student;
use App\Services\Platform\CourseAccessService;
use App\Services\Platform\StudentPlatformService;
use App\Support\AcademicTerm;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class Courses extends Component
{
    #[Url(as: 'term', except: '')]
    public string $termKey = '';

    public function render(CourseAccessService $access, StudentPlatformService $platform): View
    {
        /** @var Student $student */
        $student = auth('student')->user();
        $current = AcademicTerm::current();
        $terms = $access->studentTerms($student);

        if ($current !== null && ! $terms->contains(fn (AcademicTerm $term) => $term->equals($current))) {
            $terms->prepend($current);
        }

        $term = $terms->first(fn (AcademicTerm $term) => $term->key() === $this->termKey) ?? $current ?? $terms->first();

        return view('livewire.student.platform.courses', [
            'term' => $term,
            'terms' => $terms,
            'isCurrent' => $term?->equals($current) ?? false,
            'cards' => $term ? $platform->courseCards($student, $term) : collect(),
            'registrationStatus' => ($term && $term->equals($current)) ? $platform->currentRegistrationStatus($student, $term) : null,
        ])->extends('student.layouts.platform', ['title' => 'موادي'])->section('content');
    }
}
