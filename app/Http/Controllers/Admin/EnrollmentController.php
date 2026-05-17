<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EnrollmentStoreRequest;
use App\Http\Requests\Admin\EnrollmentUpdateRequest;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\UnitOffering;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class EnrollmentController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/enrollments/index', [
            'enrollments' => Enrollment::with([
                'student:id,reg_no,user_id',
                'student.user:id,name',
                'unitOffering:id,unit_id',
                'unitOffering.unit:id,code,name',
            ])->orderByDesc('id')->limit(200)->get(),
            'students' => Student::with('user:id,name')->orderBy('reg_no')->get(['id', 'reg_no', 'user_id']),
            'offerings' => UnitOffering::with('unit:id,code')->orderBy('id')->get(['id', 'unit_id']),
        ]);
    }

    public function store(EnrollmentStoreRequest $request): RedirectResponse
    {
        Enrollment::create($request->validated());

        return to_route('admin.enrollments.index')->with('toast', [
            'type' => 'success', 'message' => 'Enrollment created.',
        ]);
    }

    public function update(EnrollmentUpdateRequest $request, Enrollment $enrollment): RedirectResponse
    {
        $enrollment->update($request->validated());

        return to_route('admin.enrollments.index')->with('toast', [
            'type' => 'success', 'message' => 'Enrollment updated.',
        ]);
    }

    public function destroy(Enrollment $enrollment): RedirectResponse
    {
        $enrollment->delete();

        return to_route('admin.enrollments.index')->with('toast', [
            'type' => 'success', 'message' => 'Enrollment deleted.',
        ]);
    }
}
