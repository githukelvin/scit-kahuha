<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UnitOfferingStoreRequest;
use App\Http\Requests\Admin\UnitOfferingUpdateRequest;
use App\Models\Semester;
use App\Models\Unit;
use App\Models\UnitOffering;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class UnitOfferingController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/unit-offerings/index', [
            'offerings' => UnitOffering::with([
                'unit:id,code,name',
                'semester:id,name,academic_year',
                'lecturer:id,name,email',
            ])->orderByDesc('id')->get(),
            'units' => Unit::orderBy('code')->get(['id', 'code', 'name']),
            'semesters' => Semester::orderByDesc('start_date')->get(['id', 'name', 'academic_year']),
            'lecturers' => User::role('lecturer')->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    public function store(UnitOfferingStoreRequest $request): RedirectResponse
    {
        UnitOffering::create($request->validated());

        return to_route('admin.unit-offerings.index')->with('toast', [
            'type' => 'success', 'message' => 'Unit offering created.',
        ]);
    }

    public function update(UnitOfferingUpdateRequest $request, UnitOffering $unit_offering): RedirectResponse
    {
        $unit_offering->update($request->validated());

        return to_route('admin.unit-offerings.index')->with('toast', [
            'type' => 'success', 'message' => 'Unit offering updated.',
        ]);
    }

    public function destroy(UnitOffering $unit_offering): RedirectResponse
    {
        $unit_offering->delete();

        return to_route('admin.unit-offerings.index')->with('toast', [
            'type' => 'success', 'message' => 'Unit offering deleted.',
        ]);
    }
}
