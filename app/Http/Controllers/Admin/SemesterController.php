<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SemesterStoreRequest;
use App\Http\Requests\Admin\SemesterUpdateRequest;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SemesterController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/semesters/index', [
            'semesters' => Semester::query()
                ->orderByDesc('start_date')
                ->get(['id', 'name', 'academic_year', 'start_date', 'end_date', 'is_active']),
        ]);
    }

    public function store(SemesterStoreRequest $request): RedirectResponse
    {
        Semester::create($request->validated());

        return to_route('admin.semesters.index')->with('toast', [
            'type' => 'success', 'message' => 'Semester created.',
        ]);
    }

    public function update(SemesterUpdateRequest $request, Semester $semester): RedirectResponse
    {
        $semester->update($request->validated());

        return to_route('admin.semesters.index')->with('toast', [
            'type' => 'success', 'message' => 'Semester updated.',
        ]);
    }

    public function destroy(Semester $semester): RedirectResponse
    {
        $semester->delete();

        return to_route('admin.semesters.index')->with('toast', [
            'type' => 'success', 'message' => 'Semester deleted.',
        ]);
    }
}
