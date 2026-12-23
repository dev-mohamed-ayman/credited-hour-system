<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Semester;
use App\Enums\TermOutcome;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\ExamCommitteeStudent;
use App\Models\Level;
use App\Models\Setting;
use App\Models\Specialization;
use App\Models\Student;
use App\Models\Year;
use App\Services\GpaCalculator;
use App\Support\PrintBatch;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function printCardsIndex()
    {
        abort_unless(auth()->user()->can('student_cards_print.view'), 403);

        $students = Student::orderBy('name')->get(['id', 'username', 'name']);
        $specializations = Specialization::all();
        $departments = Department::all();
        $levels = Level::all();

        return view('admin.pages.student.print_card_index', compact('students', 'specializations', 'departments', 'levels'));
    }

    public function printCards(Request $request)
    {
        abort_unless(auth()->user()->can('student_cards_print.view'), 403);
        $batch = PrintBatch::fromRequest($request);

        $query = Student::query()->with(['department.specialization', 'level']);

        if ($request->has('student_ids') && count($request->student_ids) > 0) {
            $query->whereIn('id', $request->student_ids);
        } else {
            if ($request->filled('specialization_id')) {
                $departmentIds = Department::where('specialization_id', $request->specialization_id)->pluck('id');
                $query->whereIn('department_id', $departmentIds);
            }
            if ($request->filled('department_id')) {
                $query->where('department_id', $request->department_id);
            }
            if ($request->filled('level_id')) {
                $query->where('level_id', $request->level_id);
            }
        }

        $query->orderBy('username')->orderBy('id');
        $total = (clone $query)->count();

        if ($batch->needsChoice($total)) {
            return $batch->chooser($request, $total, 'طباعة الكارنيهات', route('print.student.cards.print'));
        }

        $students = $query->skip($batch->offset())->take($batch->size)->get();
        $settings = Setting::query()->firstOrCreate();

        return view('admin.pages.student.print_card', compact('students', 'settings'));
    }

    public function printSeatNumbersIndex()
    {
        abort_unless(auth()->user()->can('seat_numbers_print.view'), 403);

        $students = Student::with($this->currentExamSeats())->orderBy('name')->get(['id', 'username', 'name']);
        $specializations = Specialization::all();
        $departments = Department::all();
        $levels = Level::all();

        return view('admin.pages.student.print_seat_number_index', compact('students', 'specializations', 'departments', 'levels'));
    }

    public function printSeatNumbers(Request $request)
    {
        abort_unless(auth()->user()->can('seat_numbers_print.view'), 403);
        $batch = PrintBatch::fromRequest($request);

        $query = Student::with(['department.specialization', 'level', ...$this->currentExamSeats()]);

        if ($request->has('student_ids') && count($request->student_ids) > 0) {
            $query->whereIn('id', $request->student_ids);
        } else {
            if ($request->filled('specialization_id')) {
                $departmentIds = Department::where('specialization_id', $request->specialization_id)->pluck('id');
                $query->whereIn('department_id', $departmentIds);
            }
            if ($request->filled('department_id')) {
                $query->where('department_id', $request->department_id);
            }
            if ($request->filled('level_id')) {
                $query->where('level_id', $request->level_id);
            }
        }

        $query->orderBy('username')->orderBy('id');
        $total = (clone $query)->count();

        if ($batch->needsChoice($total)) {
            return $batch->chooser($request, $total, 'طباعة أرقام الجلوس', route('print.seat.numbers.print'));
        }

        $students = $query->skip($batch->offset())->take($batch->size)->get();
        $settings = Setting::query()->firstOrCreate();

        return view('admin.pages.student.print_seat_number', compact('students', 'settings'));
    }

    public function printCertificatesIndex(): \Illuminate\View\View
    {
        abort_unless(auth()->user()->can('certificates_print.view'), 403);

        $students = Student::orderBy('name')->get(['id', 'username', 'name', 'seat_number']);
        $specializations = Specialization::all();
        $departments = Department::all();
        $levels = Level::all();
        $years = Year::query()->orderByDesc('year')->get();
        $semesters = Semester::cases();

        return view('admin.pages.student.print_certificate_index', compact('students', 'specializations', 'departments', 'levels', 'years', 'semesters'));
    }

    public function printCertificates(Request $request): \Illuminate\View\View
    {
        abort_unless(auth()->user()->can('certificates_print.view'), 403);
        $batch = PrintBatch::fromRequest($request);

        $query = Student::with(['department.specialization', 'level']);

        if ($request->has('student_ids') && count($request->student_ids) > 0) {
            $query->whereIn('id', $request->student_ids);
        } else {
            if ($request->filled('specialization_id')) {
                $departmentIds = Department::where('specialization_id', $request->specialization_id)->pluck('id');
                $query->whereIn('department_id', $departmentIds);
            }
            if ($request->filled('department_id')) {
                $query->where('department_id', $request->department_id);
            }
            if ($request->filled('level_id')) {
                $query->where('level_id', $request->level_id);
            }
            $graduationYearId = $request->integer('graduation_year_id') ?: null;
            $graduationSemester = Semester::tryFrom((string) $request->input('graduation_semester'));

            if ($graduationYearId !== null || $graduationSemester !== null) {
                $query->whereHas('termRecords', fn ($records) => $records
                    ->where('outcome', TermOutcome::GRADUATED->value)
                    ->whereHas('closure', fn ($closure) => $closure
                        ->when($graduationYearId, fn ($byYear) => $byYear->where('year_id', $graduationYearId))
                        ->when($graduationSemester, fn ($bySemester) => $bySemester->where('semester', $graduationSemester->value))));
            }
        }

        $query->with(['termRecords' => fn ($records) => $records
            ->where('outcome', TermOutcome::GRADUATED->value)
            ->with('closure.year')
            ->latest('id')]);

        $query->orderBy('username')->orderBy('id');
        $total = (clone $query)->count();

        if ($batch->needsChoice($total)) {
            return $batch->chooser($request, $total, 'طباعة شهادات التخرج', route('print.certificates.print'));
        }

        $students = $query->with([...GpaCalculator::relations(), 'nationality', 'examCommitteeMemberships.committee.year'])->skip($batch->offset())->take($batch->size)->get();
        $settings = Setting::query()->firstOrCreate();

        $calculator = app(GpaCalculator::class);
        $cumulatives = $students->mapWithKeys(function (Student $student) use ($calculator) {
            $cumulative = $calculator->cumulative($student);

            return [$student->id => [
                'cgpa' => $cumulative['total_hours'] > 0 ? $cumulative['gpa'] : null,
                'classification' => $cumulative['total_hours'] > 0 ? $calculator->classification($cumulative['gpa']) : '',
            ]];
        });

        $lastSeats = $students->mapWithKeys(fn (Student $student) => [
            $student->id => $student->examCommitteeMemberships
                ->sortBy(fn (ExamCommitteeStudent $seat) => $seat->committee->year?->year.'|'.$seat->committee->semester->order())
                ->last(),
        ]);

        return view('admin.pages.student.print_certificate', compact('students', 'settings', 'cumulatives', 'lastSeats'));
    }

    /**
     * Eager load for each student's seat in the current term's exam committees.
     *
     * @return array<string, \Closure>
     */
    private function currentExamSeats(): array
    {
        $year = Year::current();
        $semester = $year?->getCurrentSemester();

        return [
            'examCommitteeMemberships' => fn ($query) => $query->forTerm($year, $semester)->with('committee'),
        ];
    }

    public function printReport(Student $student): \Illuminate\View\View
    {
        abort_unless(auth()->user()->can('student_profile.print_report'), 403);

        $student->load(['level', 'department.specialization', 'academicAdvisor', 'warnings']);
        $settings = Setting::query()->firstOrCreate();

        return view('admin.pages.student.print_report', compact('student', 'settings'));
    }

    public function index()
    {
        abort_unless(auth()->user()->can('students.view'), 403);

        return view('admin.pages.student.index');
    }

    public function create()
    {
        abort_unless(auth()->user()->can('students.create'), 403);

        return view('admin.pages.student.create');
    }

    public function edit(Student $student)
    {
        abort_unless(auth()->user()->can('students.edit'), 403);

        return view('admin.pages.student.edit', compact('student'));
    }

    public function show(Student $student)
    {
        abort_unless(auth()->user()->can('student_profile.view'), 403);

        return view('admin.pages.student.show', compact('student'));
    }

    public function searchIndex()
    {
        abort_unless(auth()->user()->can('student_search.view'), 403);

        return view('admin.pages.student.search');
    }
}
