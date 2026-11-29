<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Services\Platform\ExamExportService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PlatformExamExportController extends Controller
{
    public function show(Exam $exam, ExamExportService $export): BinaryFileResponse
    {
        return $export->download($exam);
    }
}
