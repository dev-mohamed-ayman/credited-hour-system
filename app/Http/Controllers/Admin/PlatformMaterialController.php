<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseMaterial;
use App\Services\Platform\CourseMaterialService;
use Symfony\Component\HttpFoundation\Response;

class PlatformMaterialController extends Controller
{
    public function show(CourseMaterial $material, CourseMaterialService $materials): Response
    {
        abort_unless($materials->exists($material), 404);

        return $materials->inlineResponse($material);
    }
}
