<?php

namespace Tests\Feature\Complaints;

use App\Models\Complaint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirectorComplaintsAuditTest extends TestCase
{
    use ComplaintsTestHelpers, RefreshDatabase;

    public function test_director_can_view_all_complaints(): void
    {
        $offering1 = $this->publishedOffering(1);
        $offering2 = $this->publishedOffering(1);
        foreach ([$offering1, $offering2] as $o) {
            $enr = $o->enrollments->first();
            Complaint::factory()->create([
                'student_id' => $enr->student_id,
                'enrollment_id' => $enr->id,
                'lecturer_id' => $o->lecturer_id,
            ]);
        }

        $director = $this->userWithRole('director');

        $this->actingAs($director)
            ->get('/approvals/complaints')
            ->assertOk()
            ->assertInertia(fn ($p) => $p->has('complaints', 2));
    }

    public function test_non_director_blocked_from_audit(): void
    {
        foreach (['admin', 'lecturer', 'student'] as $role) {
            $u = $this->userWithRole($role);
            $this->actingAs($u)->get('/approvals/complaints')->assertForbidden();
        }
    }
}
