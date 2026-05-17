<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UnitStoreRequest;
use App\Http\Requests\Admin\UnitUpdateRequest;
use App\Models\Programme;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class UnitController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/units/index', [
            'units' => Unit::with('programme:id,code,name')
                ->orderBy('code')
                ->get(['id', 'programme_id', 'code', 'name', 'credit_hours']),
            'programmes' => Programme::orderBy('code')->get(['id', 'code', 'name']),
        ]);
    }

    public function store(UnitStoreRequest $request): RedirectResponse
    {
        Unit::create($request->validated());

        return to_route('admin.units.index')->with('toast', [
            'type' => 'success', 'message' => 'Unit created.',
        ]);
    }

    public function update(UnitUpdateRequest $request, Unit $unit): RedirectResponse
    {
        $unit->update($request->validated());

        return to_route('admin.units.index')->with('toast', [
            'type' => 'success', 'message' => 'Unit updated.',
        ]);
    }

    public function destroy(Unit $unit): RedirectResponse
    {
        $unit->delete();

        return to_route('admin.units.index')->with('toast', [
            'type' => 'success', 'message' => 'Unit deleted.',
        ]);
    }
}
