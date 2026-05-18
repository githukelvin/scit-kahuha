<?php

namespace Tests\Unit\Services;

use App\Models\Programme;
use App\Models\Semester;
use App\Services\ReportsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Reports\ReportsTestHelpers;
use Tests\TestCase;

class ReportsServiceTest extends TestCase
{
    use RefreshDatabase, ReportsTestHelpers;

    public function test_pass_rate_by_unit_counts_non_f_grades(): void
    {
        $this->publishedOfferingWithGrades(['A', 'B', 'C', 'F']);

        $rows = app(ReportsService::class)->passRateByUnit();

        $this->assertCount(1, $rows);
        $this->assertSame(4, $rows[0]['total']);
        $this->assertSame(3, $rows[0]['passed']);
        $this->assertSame(75.0, $rows[0]['pass_rate']);
    }

    public function test_pass_rate_filters_by_semester(): void
    {
        $programme = Programme::factory()->create();
        $s1 = Semester::factory()->create();
        $s2 = Semester::factory()->create();
        $this->publishedOfferingWithGrades(['A', 'A'], $programme, $s1);
        $this->publishedOfferingWithGrades(['F', 'F'], $programme, $s2);

        $service = app(ReportsService::class);
        $this->assertSame(100.0, $service->passRateByUnit($s1->id)->first()['pass_rate']);
        $this->assertSame(0.0, $service->passRateByUnit($s2->id)->first()['pass_rate']);
    }

    public function test_pass_rate_filters_by_programme(): void
    {
        $p1 = Programme::factory()->create();
        $p2 = Programme::factory()->create();
        $this->publishedOfferingWithGrades(['A'], $p1);
        $this->publishedOfferingWithGrades(['F'], $p2);

        $service = app(ReportsService::class);
        $this->assertSame(100.0, $service->passRateByUnit(null, $p1->id)->first()['pass_rate']);
        $this->assertSame(0.0, $service->passRateByUnit(null, $p2->id)->first()['pass_rate']);
    }

    public function test_grade_distribution_includes_all_six_letters_even_when_zero(): void
    {
        $this->publishedOfferingWithGrades(['A', 'A']);

        $dist = app(ReportsService::class)->gradeDistribution();

        foreach (['A', 'B', 'C', 'D', 'F'] as $letter) {
            $this->assertArrayHasKey($letter, $dist);
        }
        $this->assertSame(2, $dist['A']);
        $this->assertSame(0, $dist['B']);
        $this->assertSame(0, $dist['F']);
    }

    public function test_gpa_trend_orders_by_semester_start_date(): void
    {
        $programme = Programme::factory()->create();
        $older = Semester::factory()->create(['start_date' => '2024-01-01']);
        $newer = Semester::factory()->create(['start_date' => '2025-01-01']);
        $this->publishedOfferingWithGrades(['B', 'B'], $programme, $newer);
        $this->publishedOfferingWithGrades(['A', 'A'], $programme, $older);

        $rows = app(ReportsService::class)->gpaTrendByProgramme();

        $this->assertCount(2, $rows);
        $this->assertSame(4.0, $rows[0]['gpa']);
        $this->assertSame(3.0, $rows[1]['gpa']);
    }
}
