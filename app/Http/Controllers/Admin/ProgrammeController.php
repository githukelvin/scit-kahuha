<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProgrammeStoreRequest;
use App\Http\Requests\Admin\ProgrammeUpdateRequest;
use App\Models\Programme;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProgrammeController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/programmes/index', [
            'programmes' => Programme::query()
                ->orderBy('code')
                ->get(['id', 'code', 'name', 'type', 'duration_semesters']),
        ]);
    }

    public function store(ProgrammeStoreRequest $request): RedirectResponse
    {
        Programme::create($request->validated());

        return to_route('admin.programmes.index')->with('toast', [
            'type' => 'success',
            'message' => 'Programme created.',
        ]);
    }

    public function update(ProgrammeUpdateRequest $request, Programme $programme): RedirectResponse
    {
        $programme->update($request->validated());

        return to_route('admin.programmes.index')->with('toast', [
            'type' => 'success',
            'message' => 'Programme updated.',
        ]);
    }

    public function destroy(Programme $programme): RedirectResponse
    {
        $programme->delete();

        return to_route('admin.programmes.index')->with('toast', [
            'type' => 'success',
            'message' => 'Programme deleted.',
        ]);
    }
}
