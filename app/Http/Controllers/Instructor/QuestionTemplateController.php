<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Services\Platform\CourseAccessService;
use App\Services\Platform\QuestionBankService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QuestionTemplateController extends Controller
{
    public function show(Request $request, Course $course, CourseAccessService $access, QuestionBankService $bank): BinaryFileResponse
    {
        abort_unless($access->instructorEverTaught($request->user('instructor'), $course->id), 403);

        $path = tempnam(sys_get_temp_dir(), 'questions').'.xlsx';
        $bank->writeTemplate($path);

        return response()->download($path, 'قالب-أسئلة-'.$course->code.'.xlsx')->deleteFileAfterSend();
    }
}
