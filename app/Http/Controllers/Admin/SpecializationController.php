<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Specialization;
use Illuminate\Http\Request;

class SpecializationController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->can('specializations.view'), 403);

        $specializations = Specialization::with('requirements')->latest()->get();

        return view('admin.pages.specialization.index', compact('specializations'));
    }

    public function create()
    {
        abort_unless(auth()->user()->can('specializations.create'), 403);

        return view('admin.pages.specialization.create');
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('specializations.create'), 403);

        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:specializations,code',
            'course_code' => 'required|string|max:50',
            'requirements' => 'nullable|array',
            'requirements.*.subject_name' => 'nullable|string|max:255',
            'requirements.*.min_score' => 'nullable|numeric|min:0',
        ]);

        $specialization = Specialization::create([
            'name' => $request->name,
            'code' => $request->code,
            'course_code' => $request->course_code,
        ]);

        if ($request->has('requirements')) {
            foreach ($request->requirements as $requirement) {
                // حفظ فقط المتطلبات التي تحتوي على اسم المادة والدرجة
                if (! empty($requirement['subject_name']) && isset($requirement['min_score'])) {
                    $specialization->requirements()->create($requirement);
                }
            }
        }

        return redirect()->route('specializations.index')->with('success', 'تم إضافة التخصص بنجاح');
    }

    public function edit(Specialization $specialization)
    {
        abort_unless(auth()->user()->can('specializations.edit'), 403);

        $specialization->load('requirements');

        return view('admin.pages.specialization.edit', compact('specialization'));
    }

    public function update(Request $request, Specialization $specialization)
    {
        abort_unless(auth()->user()->can('specializations.edit'), 403);

        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:specializations,code,'.$specialization->id,
            'course_code' => 'required|string|max:50',
            'requirements' => 'nullable|array',
            'requirements.*.subject_name' => 'nullable|string|max:255',
            'requirements.*.min_score' => 'nullable|numeric|min:0',
        ]);

        $specialization->update([
            'name' => $request->name,
            'code' => $request->code,
            'course_code' => $request->course_code,
        ]);

        // حذف المتطلبات القديمة وإعادة إضافة المعبأة فقط
        $specialization->requirements()->delete();

        if ($request->has('requirements')) {
            foreach ($request->requirements as $requirement) {
                if (! empty($requirement['subject_name']) && isset($requirement['min_score'])) {
                    $specialization->requirements()->create($requirement);
                }
            }
        }

        return redirect()->route('specializations.index')->with('success', 'تم تحديث التخصص بنجاح');
    }

    public function destroy(Specialization $specialization)
    {
        abort_unless(auth()->user()->can('specializations.delete'), 403);

        if ($specialization->hasBlockingRelations()) {
            return back()->with('error', $specialization->getBlockingRelationsMessage());
        }

        $specialization->delete();

        return back()->with('success', 'تم حذف التخصص بنجاح');
    }
}
