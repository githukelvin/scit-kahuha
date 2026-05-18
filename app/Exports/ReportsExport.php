<?php

namespace App\Exports;

use App\Exports\Sheets\GpaTrendSheet;
use App\Exports\Sheets\GradeDistributionSheet;
use App\Exports\Sheets\PassRateSheet;
use App\Services\ReportsService;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ReportsExport implements WithMultipleSheets
{
    public function __construct(
        private readonly ?int $semesterId = null,
        private readonly ?int $programmeId = null,
    ) {}

    public function sheets(): array
    {
        $service = app(ReportsService::class);

        return [
            new PassRateSheet($service, $this->semesterId, $this->programmeId),
            new GradeDistributionSheet($service, $this->semesterId, $this->programmeId),
            new GpaTrendSheet($service),
        ];
    }
}
