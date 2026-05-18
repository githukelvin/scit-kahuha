<?php

namespace Database\Seeders;

use App\Events\ComplaintResolved;
use App\Events\ResultsPublished;
use App\Models\Complaint;
use App\Models\Enrollment;
use App\Models\Mark;
use App\Models\Programme;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Unit;
use App\Models\UnitOffering;
use App\Models\User;
use App\Services\ResultComputer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $programmes = $this->seedProgrammes();
        $semesters = $this->seedSemesters();
        $units = $this->seedUnits($programmes);
        [$lecturers] = $this->seedStaff();
        $this->seedAdmin();
        $this->seedDirector();
        $students = $this->seedStudents($programmes);
        $offerings = $this->seedOfferings($units, $semesters['active'], $lecturers);
        $this->seedEnrollments($students, $offerings, $programmes);
        $this->seedMarks($offerings);
        $this->seedPublishedResults($offerings);
        $this->seedSubmittedOfferings($offerings);
        $this->seedComplaints($offerings);
    }

    /**
     * Seed a second offering per programme with full marks and status='submitted'
     * so the director has something fresh to approve in the demo + E2E flow,
     * without disturbing the published-results pair the rest of the seed uses.
     *
     * @param  array<int, UnitOffering>  $offerings
     */
    private function seedSubmittedOfferings(array $offerings): void
    {
        $publishedIds = collect($this->selectDemoOfferings($offerings))->pluck('id')->all();

        $byProgramme = [];
        foreach ($offerings as $offering) {
            if (in_array($offering->id, $publishedIds, true)) {
                continue;
            }
            $code = $offering->unit->programme->code;
            $byProgramme[$code] ??= $offering;
        }

        foreach ($byProgramme as $offering) {
            $offering->loadMissing('enrollments');
            foreach ($offering->enrollments as $enrollment) {
                foreach (Mark::ASSESSMENTS as $type => $max) {
                    Mark::create([
                        'enrollment_id' => $enrollment->id,
                        'assessment_type' => $type,
                        'score' => round(mt_rand(0, $max * 100) / 100, 2),
                        'max_score' => $max,
                        'entered_by' => $offering->lecturer_id,
                    ]);
                }
            }
            $offering->update(['status' => 'submitted']);
        }
    }

    /**
     * Seed a believable lecturer complaints queue: 5 complaints spread
     * across the published offerings, mixing the four statuses.
     *
     * @param  array<int, UnitOffering>  $offerings
     */
    private function seedComplaints(array $offerings): void
    {
        // Suppress ComplaintResolved fan-out during seeding so resolved/rejected
        // rows don't queue 2 notification jobs per seed.
        Event::fake([ComplaintResolved::class]);

        $published = array_values(array_filter(
            $this->selectDemoOfferings($offerings),
            fn (UnitOffering $o) => $o->fresh()->status === 'published',
        ));
        if ($published === []) {
            return;
        }

        $mix = [
            Complaint::STATUS_OPEN,
            Complaint::STATUS_OPEN,
            Complaint::STATUS_IN_REVIEW,
            Complaint::STATUS_RESOLVED,
            Complaint::STATUS_REJECTED,
        ];

        $i = 0;
        foreach ($mix as $status) {
            $offering = $published[$i % count($published)];
            $offering->loadMissing('enrollments.student', 'unit');
            $enrollment = $offering->enrollments[$i % $offering->enrollments->count()];
            $row = [
                'student_id' => $enrollment->student_id,
                'enrollment_id' => $enrollment->id,
                'lecturer_id' => $offering->lecturer_id,
                'subject' => "Concern about {$offering->unit->code} grade",
                'description' => 'I believe one of my assessment scores was not recorded correctly. Please review the breakdown and confirm.',
                'status' => $status,
            ];
            if (in_array($status, [Complaint::STATUS_RESOLVED, Complaint::STATUS_REJECTED], true)) {
                $row['resolution'] = $status === Complaint::STATUS_RESOLVED
                    ? 'I re-checked the records; the score reflects the marked work. Reach out if you would like a meeting to review the script.'
                    : 'After review the marks are consistent with the rubric. Closing this complaint.';
                $row['resolved_at'] = now();
            }
            Complaint::create($row);
            $i++;
        }
    }

    /**
     * Pick one offering from each programme (DIT + BSCC) for the "fully demoed"
     * set. Both seedMarks and seedPublishedResults use the same selection so
     * that demo students from BOTH programmes have render-ready data in
     * Sprint 4. Without this, only one programme's students would see results.
     *
     * @param  array<int, UnitOffering>  $offerings
     * @return array<int, UnitOffering>
     */
    private function selectDemoOfferings(array $offerings): array
    {
        $byProgramme = [];
        foreach ($offerings as $offering) {
            $code = $offering->unit->programme->code;
            $byProgramme[$code] ??= $offering;
        }

        return array_values($byProgramme);
    }

    /**
     * Take the offerings selected for the demo set and publish them via
     * ResultComputer so Sprint 4 has render-ready data on `migrate:fresh --seed`.
     *
     * @param  array<int, UnitOffering>  $offerings
     */
    private function seedPublishedResults(array $offerings): void
    {
        // Suppress the ResultsPublished event during seeding so we don't
        // dispatch ~30 notification jobs on every `migrate:fresh --seed`.
        // The event remains active during real director approval flows.
        Event::fake([ResultsPublished::class]);

        $computer = new ResultComputer;
        foreach ($this->selectDemoOfferings($offerings) as $offering) {
            $computer->publish($offering->fresh(), approvedBy: null);
        }
    }

    /**
     * Seed full mark sets for one offering per programme so the demo set has
     * realistic data ready for the director-approval walkthrough.
     *
     * @param  array<int, UnitOffering>  $offerings
     */
    private function seedMarks(array $offerings): void
    {
        $sample = $this->selectDemoOfferings($offerings);
        foreach ($sample as $offering) {
            foreach ($offering->enrollments as $enrollment) {
                foreach (Mark::ASSESSMENTS as $type => $max) {
                    Mark::create([
                        'enrollment_id' => $enrollment->id,
                        'assessment_type' => $type,
                        'score' => round(mt_rand(0, $max * 100) / 100, 2),
                        'max_score' => $max,
                        'entered_by' => $offering->lecturer_id,
                    ]);
                }
            }
        }
    }

    /** @return array{dit: Programme, bscc: Programme} */
    private function seedProgrammes(): array
    {
        return [
            'dit' => Programme::create([
                'code' => 'DIT',
                'name' => 'Diploma in Information Technology',
                'type' => 'diploma',
                'duration_semesters' => 6,
            ]),
            'bscc' => Programme::create([
                'code' => 'BSCC',
                'name' => 'Bachelor of Technology in Computer Science',
                'type' => 'btech',
                'duration_semesters' => 8,
            ]),
        ];
    }

    /** @return array{prior: Semester, active: Semester} */
    private function seedSemesters(): array
    {
        return [
            'prior' => Semester::create([
                'name' => 'Y1S1',
                'academic_year' => '2024/2025',
                'start_date' => '2024-09-01',
                'end_date' => '2025-01-31',
                'is_active' => false,
            ]),
            'active' => Semester::create([
                'name' => 'Y1S2',
                'academic_year' => '2024/2025',
                'start_date' => '2025-02-01',
                'end_date' => '2025-06-30',
                'is_active' => true,
            ]),
        ];
    }

    /**
     * @param  array{dit: Programme, bscc: Programme}  $programmes
     * @return array<int, Unit>
     */
    private function seedUnits(array $programmes): array
    {
        $catalogue = [
            'dit' => [
                ['SCIT1101', 'Introduction to Computer Studies', 3],
                ['SCIT1102', 'Programming Fundamentals', 4],
                ['SCIT1103', 'Database Concepts', 3],
                ['SCIT1104', 'Web Design Foundations', 3],
                ['SCIT1105', 'Communication Skills', 3],
            ],
            'bscc' => [
                ['BSCC2101', 'Data Structures and Algorithms', 4],
                ['BSCC2102', 'Operating Systems', 4],
                ['BSCC2103', 'Computer Networks', 3],
                ['BSCC2104', 'Software Engineering', 3],
                ['BSCC2105', 'Discrete Mathematics', 3],
            ],
        ];

        $units = [];
        foreach ($catalogue as $key => $rows) {
            foreach ($rows as [$code, $name, $hours]) {
                $units[] = Unit::create([
                    'programme_id' => $programmes[$key]->id,
                    'code' => $code,
                    'name' => $name,
                    'credit_hours' => $hours,
                ]);
            }
        }

        return $units;
    }

    /** @return array{0: array<int, User>} */
    private function seedStaff(): array
    {
        $lecturers = [];
        foreach (range(1, 3) as $i) {
            $u = User::create([
                'name' => "Lecturer {$i}",
                'email' => "lecturer{$i}@scit.tukenya.ac.ke",
                'phone' => '+25471000000'.$i,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $u->assignRole('lecturer');
            $lecturers[] = $u;
        }

        return [$lecturers];
    }

    private function seedAdmin(): User
    {
        $u = User::create([
            'name' => 'Admin User',
            'email' => 'admin@scit.tukenya.ac.ke',
            'phone' => '+254710000099',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);
        $u->assignRole('admin');

        return $u;
    }

    private function seedDirector(): User
    {
        $u = User::create([
            'name' => 'School Director',
            'email' => 'director@scit.tukenya.ac.ke',
            'phone' => '+254710000098',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);
        $u->assignRole('director');

        return $u;
    }

    /**
     * @param  array{dit: Programme, bscc: Programme}  $programmes
     * @return array<int, Student>
     */
    private function seedStudents(array $programmes): array
    {
        $students = [];
        $regCounter = 10000;

        foreach (['dit', 'bscc'] as $key) {
            foreach (range(1, 15) as $i) {
                $user = User::create([
                    'name' => "Student {$key}{$i}",
                    'email' => "{$key}.student{$i}@scit.tukenya.ac.ke",
                    'phone' => '+254700'.str_pad((string) $regCounter, 5, '0', STR_PAD_LEFT),
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ]);
                $user->assignRole('student');

                $students[] = Student::create([
                    'user_id' => $user->id,
                    'reg_no' => 'SCIE/'.str_pad((string) $regCounter++, 5, '0', STR_PAD_LEFT).'P/2024',
                    'programme_id' => $programmes[$key]->id,
                    'current_semester' => 2,
                    'year_admitted' => 2024,
                ]);
            }
        }

        return $students;
    }

    /**
     * @param  array<int, Unit>  $units
     * @param  array<int, User>  $lecturers
     * @return array<int, UnitOffering>
     */
    private function seedOfferings(array $units, Semester $activeSemester, array $lecturers): array
    {
        $offerings = [];
        foreach ($units as $i => $unit) {
            $offerings[] = UnitOffering::create([
                'unit_id' => $unit->id,
                'semester_id' => $activeSemester->id,
                'lecturer_id' => $lecturers[$i % count($lecturers)]->id,
                'status' => 'open',
            ]);
        }

        return $offerings;
    }

    /**
     * @param  array<int, Student>  $students
     * @param  array<int, UnitOffering>  $offerings
     * @param  array{dit: Programme, bscc: Programme}  $programmes
     */
    private function seedEnrollments(array $students, array $offerings, array $programmes): void
    {
        // Map offerings by their unit's programme_id for fast lookup
        $offeringsByProgramme = [];
        foreach ($offerings as $offering) {
            $offeringsByProgramme[$offering->unit->programme_id][] = $offering;
        }

        foreach ($students as $student) {
            $matching = $offeringsByProgramme[$student->programme_id] ?? [];
            foreach ($matching as $offering) {
                Enrollment::create([
                    'student_id' => $student->id,
                    'unit_offering_id' => $offering->id,
                    'status' => 'active',
                ]);
            }
        }
    }
}
