<?php

namespace Tests\Feature\Reports;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsAccessTest extends TestCase
{
    use RefreshDatabase, ReportsTestHelpers;

    public function test_director_can_access_reports(): void
    {
        $this->actingAs($this->userWithRole('director'))->get('/reports')->assertOk();
    }

    public function test_admin_can_access_reports(): void
    {
        $this->actingAs($this->userWithRole('admin'))->get('/reports')->assertOk();
    }

    public function test_student_blocked_from_reports(): void
    {
        $this->actingAs($this->userWithRole('student'))->get('/reports')->assertForbidden();
    }

    public function test_lecturer_blocked_from_reports(): void
    {
        $this->actingAs($this->userWithRole('lecturer'))->get('/reports')->assertForbidden();
    }
}
