<?php

namespace Tests\Feature\Reports;

use App\Models\Programme;
use App\Models\Semester;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsPagePropsTest extends TestCase
{
    use RefreshDatabase, ReportsTestHelpers;

    public function test_index_returns_expected_inertia_props(): void
    {
        $this->publishedOfferingWithGrades(['A', 'F']);

        $this->actingAs($this->userWithRole('director'))
            ->get('/reports')
            ->assertOk()
            ->assertInertia(fn ($p) => $p
                ->has('filters')
                ->has('semesters')
                ->has('programmes')
                ->has('kpis')
                ->has('pass_rate', 1)
                ->has('grade_distribution')
                ->has('gpa_trend')
            );
    }

    public function test_semester_filter_is_echoed_back_in_props(): void
    {
        $semester = Semester::factory()->create();
        $this->publishedOfferingWithGrades(['A'], null, $semester);

        $this->actingAs($this->userWithRole('director'))
            ->get('/reports?semester='.$semester->id)
            ->assertInertia(fn ($p) => $p->where('filters.semester', $semester->id));
    }

    public function test_programme_filter_is_echoed_back_in_props(): void
    {
        $programme = Programme::factory()->create();
        $this->publishedOfferingWithGrades(['A'], $programme);

        $this->actingAs($this->userWithRole('director'))
            ->get('/reports?programme='.$programme->id)
            ->assertInertia(fn ($p) => $p->where('filters.programme', $programme->id));
    }

    public function test_kpis_contain_top_and_bottom_unit(): void
    {
        $this->publishedOfferingWithGrades(['A', 'A']);
        $this->publishedOfferingWithGrades(['F', 'F']);

        $this->actingAs($this->userWithRole('director'))
            ->get('/reports')
            ->assertInertia(fn ($p) => $p
                ->has('kpis.top_unit')
                ->has('kpis.bottom_unit')
                ->where('kpis.top_unit.pass_rate', fn ($v) => (float) $v === 100.0)
                ->where('kpis.bottom_unit.pass_rate', fn ($v) => (float) $v === 0.0)
            );
    }
}
