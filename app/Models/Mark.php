<?php

namespace App\Models;

use Database\Factories\MarkFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mark extends Model
{
    /** @use HasFactory<MarkFactory> */
    use HasFactory;

    protected $fillable = ['enrollment_id', 'assessment_type', 'score', 'max_score', 'entered_by'];

    /** Assessment type → max_score. Single source of truth. */
    public const ASSESSMENTS = [
        'cat1' => 10,
        'cat2' => 10,
        'assignment' => 5,
        'lab' => 5,
        'exam' => 70,
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'max_score' => 'integer',
        ];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    /** Grade band → grade letter (per PLAN.md §2.2). */
    public static function gradeFor(float $total): string
    {
        return match (true) {
            $total >= 70 => 'A',
            $total >= 60 => 'B',
            $total >= 50 => 'C',
            $total >= 40 => 'D',
            default => 'F',
        };
    }
}
