<?php

namespace App\Exports\Sheets;

use App\Services\ReportsService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class PassRateSheet implements FromCollection, WithHeadings, WithTitle
{
    public function __construct(
        private readonly ReportsService $service,
        private readonly ?int $semesterId,
        private readonly ?int $programmeId,
    ) {}

    public function title(): string
    {
        return 'Pass Rate';
    }

    public function headings(): array
    {
        return ['Unit code', 'Unit name', 'Semester', 'Total', 'Passed', 'Pass rate %'];
    }

    public function collection(): Collection
    {
        return $this->service
            ->passRateByUnit($this->semesterId, $this->programmeId)
            ->map(fn ($r) => [
                $r['unit_code'],
                $r['unit_name'],
                $r['semester'],
                $r['total'],
                $r['passed'],
                $r['pass_rate'],
            ])
            ->values();
    }
}
