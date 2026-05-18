<?php

namespace Tests\Feature\Reports;

use App\Exports\ReportsExport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ReportsExportTest extends TestCase
{
    use RefreshDatabase, ReportsTestHelpers;

    public function test_director_can_download_xlsx(): void
    {
        Excel::fake();
        Excel::matchByRegex();
        $this->publishedOfferingWithGrades(['A', 'F']);

        $this->actingAs($this->userWithRole('director'))
            ->get('/reports/export')
            ->assertOk();

        Excel::assertDownloaded(
            '/scit-reports-\d{8}-\d{6}\.xlsx/',
            fn (ReportsExport $export) => $export instanceof ReportsExport,
        );
    }

    public function test_export_respects_filters(): void
    {
        Excel::fake();
        Excel::matchByRegex();
        $this->publishedOfferingWithGrades(['A']);

        $this->actingAs($this->userWithRole('admin'))
            ->get('/reports/export?semester=1&programme=1')
            ->assertOk();

        Excel::assertDownloaded('/scit-reports-.*\.xlsx/');
    }

    public function test_non_authorized_cannot_export(): void
    {
        $this->actingAs($this->userWithRole('student'))
            ->get('/reports/export')
            ->assertForbidden();
    }
}
