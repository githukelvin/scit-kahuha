<?php

namespace App\Exports\Sheets;

use App\Services\ReportsService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class GradeDistributionSheet implements FromArray, WithHeadings, WithTitle
{
    public function __construct(
        private readonly ReportsService $service,
        private readonly ?int $semesterId,
        private readonly ?int $programmeId,
    ) {}

    public function title(): string
    {
        return 'Grade Distribution';
    }

    public function headings(): array
    {
        return ['Grade', 'Count'];
    }

    public function array(): array
    {
        $dist = $this->service->gradeDistribution($this->semesterId, $this->programmeId);

        return array_map(fn ($grade, $count) => [$grade, $count], array_keys($dist), array_values($dist));
    }
}
