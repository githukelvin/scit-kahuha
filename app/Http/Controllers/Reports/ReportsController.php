<?php

namespace App\Http\Controllers\Reports;

use App\Exports\ReportsExport;
use App\Http\Controllers\Controller;
use App\Models\Programme;
use App\Models\Semester;
use App\Services\ReportsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportsController extends Controller
{
    public function __construct(private readonly ReportsService $reports) {}

    public function index(Request $request): InertiaResponse
    {
        $semesterId = $this->resolveId($request, 'semester');
        $programmeId = $this->resolveId($request, 'programme');

        return Inertia::render('reports/index', [
            'filters' => [
                'semester' => $semesterId,
                'programme' => $programmeId,
            ],
            'semesters' => Semester::query()
                ->orderByDesc('start_date')
                ->get(['id', 'name', 'academic_year']),
            'programmes' => Programme::query()
                ->orderBy('code')
                ->get(['id', 'code', 'name']),
            'kpis' => $this->reports->kpis($semesterId, $programmeId),
            'pass_rate' => $this->reports->passRateByUnit($semesterId, $programmeId),
            'grade_distribution' => $this->reports->gradeDistribution($semesterId, $programmeId),
            'gpa_trend' => $this->reports->gpaTrendByProgramme(),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $semesterId = $this->resolveId($request, 'semester');
        $programmeId = $this->resolveId($request, 'programme');

        $name = 'scit-reports-'.now()->format('Ymd-His').'.xlsx';

        return Excel::download(new ReportsExport($semesterId, $programmeId), $name);
    }

    private function resolveId(Request $request, string $key): ?int
    {
        $value = $request->integer($key);

        return $value > 0 ? $value : null;
    }
}
