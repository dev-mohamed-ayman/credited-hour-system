<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\CourseMaterial;
use App\Models\Student;
use App\Services\Platform\CourseAccessService;
use App\Services\Platform\CourseMaterialService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class MaterialController extends Controller
{
    public function __construct(private CourseAccessService $access, private CourseMaterialService $materials) {}

    public function show(Request $request, int $material): View|RedirectResponse
    {
        $student = $this->student($request);
        $material = CourseMaterial::with('course', 'instructor')->find($material);

        if ($material === null || ! $this->access->studentCanAccessMaterial($student, $material)) {
            return redirect()->route('student.courses.index')->with('error', 'هذا الملف غير متاح لك أو تم حذفه.');
        }

        if (! $this->materials->exists($material)) {
            return redirect()->route('student.courses.show', [$material->course_id, 'term' => $material->year_id.':'.$material->semester->value])
                ->with('error', 'تعذر فتح الملف حاليًا، برجاء إبلاغ دكتور المادة.');
        }

        $this->materials->recordView($material, $student);

        return view('student.platform.material-viewer', [
            'material' => $material,
            'student' => $student,
            'streamUrl' => URL::temporarySignedRoute('student.materials.stream', now()->addMinutes(30), ['material' => $material->id]),
            'downloadable' => $material->isDownloadable(),
            'backUrl' => route('student.courses.show', [$material->course_id, 'term' => $material->year_id.':'.$material->semester->value]),
        ]);
    }

    public function stream(Request $request, int $material): Response
    {
        $student = $this->student($request);
        $material = CourseMaterial::with('course')->find($material);

        abort_if($material === null || ! $this->access->studentCanAccessMaterial($student, $material), 404);

        // Only the in-page viewer may fetch the bytes; opening the URL directly
        // in a tab would hand the file to the browser's own PDF viewer.
        abort_unless($request->header('X-Platform-Viewer') === '1', 403);
        abort_if($request->header('Sec-Fetch-Dest') === 'document', 403);

        abort_unless($this->materials->exists($material), 404);

        return $this->materials->inlineResponse($material);
    }

    public function download(Request $request, int $material): Response|RedirectResponse
    {
        $student = $this->student($request);
        $material = CourseMaterial::with('course')->find($material);

        if ($material === null || ! $this->access->studentCanAccessMaterial($student, $material)) {
            return redirect()->route('student.courses.index')->with('error', 'هذا الملف غير متاح لك أو تم حذفه.');
        }

        if (! $material->isDownloadable()) {
            return redirect()->route('student.materials.show', $material->id)->with('info', 'هذا الملف متاح للعرض فقط داخل المنصة.');
        }

        if (! $this->materials->exists($material)) {
            return back()->with('error', 'تعذر تحميل الملف حاليًا، برجاء إبلاغ دكتور المادة.');
        }

        $this->materials->recordDownload($material, $student);

        return $this->materials->downloadResponse($material);
    }

    private function student(Request $request): Student
    {
        return $request->user('student');
    }
}
