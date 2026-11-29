<?php

namespace App\Livewire\Student;

use App\Enums\RegistrationStatus;
use App\Enums\Student\StudentWarningType;
use App\Models\Registration;
use App\Models\Setting;
use App\Models\Year;
use App\Services\GpaCalculator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Component;

class Dashboard extends Component
{
    public function calculateCumulativeStats(object $student): array
    {
        $student->loadMissing([
            'registrations' => fn ($q) => $q->with(['courses.course', 'courses.grade', 'year']),
        ]);

        $registeredHours = $student->registrations
            ->reject(fn (Registration $registration) => in_array($registration->status, [RegistrationStatus::REJECTED, RegistrationStatus::CANCELLED], true))
            ->flatMap->courses
            ->sum(fn ($courseReg) => (int) $courseReg->course?->hours);

        $gpa = app(GpaCalculator::class)->cumulative($student, publishedOnly: true);

        return [
            'cgpa' => $gpa['gpa'],
            'earned_hours' => $gpa['earned_hours'],
            'registered_hours' => $registeredHours,
            'total_hours_for_gpa' => $gpa['total_hours'],
        ];
    }

    public function getGraduationRequiredHours(): int
    {
        return Setting::graduationRequiredHours();
    }

    public function getWarningThreshold(): float
    {
        return Setting::warningGpaThreshold();
    }

    public function getCurrentSemesterRegistration(object $student): ?Registration
    {
        $currentYear = Year::current();
        if (! $currentYear) {
            return null;
        }

        $currentSemester = $currentYear->getCurrentSemester();
        if (! $currentSemester) {
            return null;
        }

        return $student->registrations()
            ->where('year_id', $currentYear->id)
            ->where('semester', $currentSemester->value)
            ->first();
    }

    public function getActiveWarnings(object $student): Collection
    {
        return $student->warnings()
            ->where('is_active', true)
            ->latest()
            ->get();
    }

    public function getUnpaidFeeTickets(object $student): Collection
    {
        if (! method_exists($student, 'feeTickets')) {
            return collect();
        }

        try {
            return $student->feeTickets()
                ->unpaid()
                ->latest()
                ->get();
        } catch (\Throwable) {
            return collect();
        }
    }

    public function render(): View
    {
        $student = auth('student')->user();
        $student->loadMissing(['level', 'section', 'section.department', 'academicAdvisor']);

        $stats = $this->calculateCumulativeStats($student);
        $requiredHours = $this->getGraduationRequiredHours();
        $warningThreshold = $this->getWarningThreshold();
        $activeWarnings = $this->getActiveWarnings($student);
        $warningCount = $activeWarnings->count();
        $dangerCount = $activeWarnings->where('type', StudentWarningType::DANGER)->count();
        $warningOnlyCount = $activeWarnings->where('type', StudentWarningType::WARNING)->count();

        $currentRegistration = $this->getCurrentSemesterRegistration($student);
        $currentYear = Year::current();
        $currentSemester = $currentYear?->getCurrentSemester();
        $examSeat = $student->currentExamSeat(publishedOnly: true);
        $unpaidFeeTickets = $this->getUnpaidFeeTickets($student);
        $hasUnpaidFees = $unpaidFeeTickets->isNotEmpty();

        $walletService = app(\App\Services\WalletService::class);
        $walletBalance = $walletService->getBalance($student);
        $walletTransactions = $student->walletTransactions()->with('year')->latest()->take(5)->get();

        $cgpaColorClass = match (true) {
            $stats['cgpa'] >= 3 => 'bg-success',
            $stats['cgpa'] >= 2 => 'bg-warning',
            default => 'bg-danger',
        };

        $warningColorClass = match (true) {
            $dangerCount > 0 => 'text-danger',
            $warningOnlyCount > 0 => 'text-warning',
            default => 'text-success',
        };

        $term = \App\Support\AcademicTerm::current();
        $platform = app(\App\Services\Platform\StudentPlatformService::class);
        $platformEnabled = $term !== null && ! $student->isPortalReadOnly();
        $todayKey = \App\Services\Platform\TimetableService::todayKey();
        $todayLectures = $platformEnabled && $todayKey
            ? app(\App\Services\Platform\TimetableService::class)->forStudent($student, $term)
                ->filter(fn ($lecture) => $lecture->day->value === $todayKey)
                ->sortBy('start_time')
                ->values()
            : collect();

        return view('livewire.student.dashboard', [
            'term' => $term,
            'platformEnabled' => $platformEnabled,
            'courseCards' => $platformEnabled ? $platform->courseCards($student, $term) : collect(),
            'platformExams' => $platformEnabled ? $platform->openOrUpcomingExams($student)->take(4) : collect(),
            'recentMaterials' => $platformEnabled ? $platform->recentMaterials($student, $term, 6) : collect(),
            'todayLectures' => $todayLectures,
            'platform' => $platform,
            'student' => $student,
            'examSeat' => $examSeat,
            'stats' => $stats,
            'requiredHours' => $requiredHours,
            'warningThreshold' => $warningThreshold,
            'activeWarnings' => $activeWarnings,
            'warningCount' => $warningCount,
            'warningColorClass' => $warningColorClass,
            'dangerCount' => $dangerCount,
            'warningOnlyCount' => $warningOnlyCount,
            'currentRegistration' => $currentRegistration,
            'currentYear' => $currentYear,
            'currentSemester' => $currentSemester,
            'hasUnpaidFees' => $hasUnpaidFees,
            'unpaidFeeTickets' => $unpaidFeeTickets,
            'cgpaColorClass' => $cgpaColorClass,
            'walletBalance' => $walletBalance,
            'walletTransactions' => $walletTransactions,
        ])
            ->extends('student.layouts.platform', ['title' => 'الرئيسية'])
            ->section('content');
    }
}
