<?php

namespace App\Http\Controllers\Director;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ComplaintsController extends Controller
{
    public function index(): InertiaResponse
    {
        $complaints = Complaint::query()
            ->with([
                'student.user:id,name,email',
                'lecturer:id,name',
                'enrollment.unitOffering.unit',
                'enrollment.unitOffering.semester',
            ])
            ->latest()
            ->limit(500)
            ->get()
            ->map(fn (Complaint $c) => [
                'id' => $c->id,
                'subject' => $c->subject,
                'status' => $c->status,
                'student_name' => $c->student?->user?->name ?? '—',
                'student_reg_no' => $c->student?->reg_no,
                'unit_code' => $c->enrollment->unitOffering->unit->code,
                'semester' => $c->enrollment->unitOffering->semester->name,
                'lecturer_name' => $c->lecturer?->name ?? '—',
                'resolution_preview' => $c->resolution
                    ? Str::limit($c->resolution, 100)
                    : null,
                'created_at' => $c->created_at?->toDateTimeString(),
                'resolved_at' => $c->resolved_at?->toDateTimeString(),
            ]);

        return Inertia::render('director/complaints/index', [
            'complaints' => $complaints,
        ]);
    }
}
