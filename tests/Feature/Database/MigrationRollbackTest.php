<?php

namespace Tests\Feature\Database;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigrationRollbackTest extends TestCase
{
    public function test_domain_migrations_can_roll_back_and_re_apply(): void
    {
        // Start from a known-clean state.
        Artisan::call('migrate:fresh');

        $this->assertTrue(Schema::hasTable('results'));
        $this->assertTrue(Schema::hasTable('marks'));
        $this->assertTrue(Schema::hasTable('enrollments'));
        $this->assertTrue(Schema::hasTable('unit_offerings'));
        $this->assertTrue(Schema::hasTable('students'));
        $this->assertTrue(Schema::hasTable('units'));
        $this->assertTrue(Schema::hasTable('semesters'));
        $this->assertTrue(Schema::hasTable('programmes'));
        $this->assertTrue(Schema::hasTable('complaints'));

        // Roll back the 12 most recent migrations: 9 domain (Sprints 1-3) +
        // notifications table + phone-on-users (Sprint 5) + complaints (Sprint 6).
        Artisan::call('migrate:rollback', ['--step' => 12]);

        $this->assertFalse(Schema::hasTable('complaints'));
        $this->assertFalse(Schema::hasTable('results'));
        $this->assertFalse(Schema::hasTable('marks'));
        $this->assertFalse(Schema::hasTable('enrollments'));
        $this->assertFalse(Schema::hasTable('unit_offerings'));
        $this->assertFalse(Schema::hasTable('students'));
        $this->assertFalse(Schema::hasTable('units'));
        $this->assertFalse(Schema::hasTable('semesters'));
        $this->assertFalse(Schema::hasTable('programmes'));

        // Re-apply.
        Artisan::call('migrate');

        $this->assertTrue(Schema::hasTable('enrollments'));
        $this->assertTrue(Schema::hasTable('programmes'));
    }
}
