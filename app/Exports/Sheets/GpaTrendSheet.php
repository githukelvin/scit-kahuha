<?php

namespace App\Exports\Sheets;

use App\Services\ReportsService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class GpaTrendSheet implements FromCollection, WithHeadings, WithTitle
{
    public function __construct(private readonly ReportsService $service) {}

    public function title(): string
    {
        return 'GPA Trend';
    }

    public function headings(): array
    {
        return ['Semester', 'Academic Year', 'Programme', 'Programme Name', 'Weighted GPA'];
    }

    public function collection(): Collection
    {
        return $this->service
            ->gpaTrendByProgramme()
            ->map(fn ($r) => [
                $r['semester'],
                $r['academic_year'],
                $r['programme_code'],
                $r['programme_name'],
                $r['gpa'],
            ])
            ->values();
    }
}
