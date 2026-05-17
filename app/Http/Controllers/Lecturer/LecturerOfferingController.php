<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\UnitOffering;
use Inertia\Inertia;
use Inertia\Response;

class LecturerOfferingController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('lecturer/teaching/index', [
            'offerings' => UnitOffering::query()
                ->with(['unit:id,code,name', 'semester:id,name,academic_year'])
                ->where('lecturer_id', auth()->id())
                ->withCount('enrollments')
                ->orderByDesc('id')
                ->get(),
        ]);
    }
}
