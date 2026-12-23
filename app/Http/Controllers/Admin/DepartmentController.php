<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDepartmentRequest;
use App\Http\Requests\Admin\UpdateDepartmentRequest;
use App\Models\Department;
use App\Models\Specialization;

class DepartmentController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->can('departments.view'), 403);

        $departments = Department::with('specialization')->latest()->get();

        return view('admin.pages.department.index', compact('departments'));
    }

    public function create()
    {
        abort_unless(auth()->user()->can('departments.create'), 403);

        $specializations = Specialization::all();

        return view('admin.pages.department.create', compact('specializations'));
    }

    public function store(StoreDepartmentRequest $request)
    {
        abort_unless(auth()->user()->can('departments.create'), 403);

        Department::create($request->validated());

        return redirect()->route('departments.index')->with('success', 'تم إضافة الشعبة بنجاح');
    }

    public function edit(Department $department)
    {
        abort_unless(auth()->user()->can('departments.edit'), 403);

        $specializations = Specialization::all();

        return view('admin.pages.department.edit', compact('department', 'specializations'));
    }

    public function update(UpdateDepartmentRequest $request, Department $department)
    {
        abort_unless(auth()->user()->can('departments.edit'), 403);

        $department->update($request->validated());

        return redirect()->route('departments.index')->with('success', 'تم تحديث الشعبة بنجاح');
    }

    public function destroy(Department $department)
    {
        abort_unless(auth()->user()->can('departments.delete'), 403);

        if ($department->hasBlockingRelations()) {
            return back()->with('error', $department->getBlockingRelationsMessage());
        }

        $department->delete();

        return back()->with('success', 'تم حذف الشعبة بنجاح');
    }
}
