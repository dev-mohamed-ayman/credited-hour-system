<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Services\Platform\CourseAccessService;
use App\Services\Platform\ExamExportService;
use App\Support\AcademicTerm;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExamExportController extends Controller
{
    public function show(Request $request, Exam $exam, CourseAccessService $access, ExamExportService $export): BinaryFileResponse
    {
        abort_unless($access->instructorTeaches($request->user('instructor'), $exam->course_id, new AcademicTerm($exam->year_id, $exam->semester)), 403);

        return $export->download($exam);
    }
}
