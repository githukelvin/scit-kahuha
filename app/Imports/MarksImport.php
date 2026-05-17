<?php

namespace App\Imports;

use App\Models\Mark;
use App\Models\UnitOffering;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class MarksImport implements ToCollection, WithHeadingRow
{
    public int $importedCount = 0;

    /** @var array<int, string> */
    public array $errors = [];

    public function __construct(
        private readonly UnitOffering $offering,
        private readonly int $lecturerId,
    ) {}

    public function collection(Collection $rows): void
    {
        // Map reg_no → enrollment_id for this offering
        $enrollmentMap = $this->offering->enrollments()
            ->with('student:id,reg_no')
            ->get()
            ->mapWithKeys(fn ($e) => [strtolower($e->student->reg_no) => $e->id])
            ->all();

        $assessmentKeys = array_keys(Mark::ASSESSMENTS);

        foreach ($rows as $i => $row) {
            $rowNum = $i + 2; // header is row 1
            $regNo = strtolower(trim((string) ($row['reg_no'] ?? '')));

            if ($regNo === '') {
                $this->errors[] = "Row {$rowNum}: empty reg_no";

                continue;
            }

            if (! isset($enrollmentMap[$regNo])) {
                $this->errors[] = "Row {$rowNum}: reg_no {$row['reg_no']} not enrolled in this offering";

                continue;
            }

            $enrollmentId = $enrollmentMap[$regNo];

            foreach ($assessmentKeys as $type) {
                $value = $row[$type] ?? null;
                if ($value === null || $value === '') {
                    continue; // skip blank cells
                }
                $score = (float) $value;
                $max = Mark::ASSESSMENTS[$type];

                if ($score < 0 || $score > $max) {
                    $this->errors[] = "Row {$rowNum}: {$type}={$score} out of range (0..{$max})";

                    continue;
                }

                Mark::updateOrCreate(
                    ['enrollment_id' => $enrollmentId, 'assessment_type' => $type],
                    ['score' => $score, 'max_score' => $max, 'entered_by' => $this->lecturerId],
                );
            }

            $this->importedCount++;
        }
    }
}
