<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\CourseMaterial;
use App\Services\Platform\CourseAccessService;
use App\Services\Platform\CourseMaterialService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MaterialFileController extends Controller
{
    public function show(Request $request, CourseMaterial $material, CourseAccessService $access, CourseMaterialService $materials): Response
    {
        abort_unless($access->instructorEverTaught($request->user('instructor'), $material->course_id), 403);
        abort_unless($materials->exists($material), 404);

        return $materials->inlineResponse($material);
    }
}
