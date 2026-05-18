<?php

namespace App\Models;

use Database\Factories\ResultFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Result extends Model
{
    /** @use HasFactory<ResultFactory> */
    use HasFactory;

    protected $fillable = [
        'enrollment_id',
        'total_score',
        'grade',
        'credit_points',
        'status',
        'approved_by',
        'published_at',
    ];

    /** Grade letter → grade points (TUK standard, per PLAN.md §2.2). */
    public const GRADE_POINTS = [
        'A' => 4.0,
        'B' => 3.0,
        'C' => 2.0,
        'D' => 1.0,
        'F' => 0.0,
    ];

    public const STATUSES = ['draft', 'published'];

    protected function casts(): array
    {
        return [
            'total_score' => 'decimal:2',
            'credit_points' => 'decimal:2',
            'published_at' => 'datetime',
        ];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** Pass = anything that earns credit points (grade ≠ F). */
    public function isPass(): bool
    {
        return $this->grade !== 'F';
    }
}
