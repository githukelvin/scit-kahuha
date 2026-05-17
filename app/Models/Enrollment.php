<?php

namespace App\Models;

use Database\Factories\EnrollmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    /** @use HasFactory<EnrollmentFactory> */
    use HasFactory;

    protected $fillable = ['student_id', 'unit_offering_id', 'status'];

    public const STATUSES = ['active', 'dropped', 'completed'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function unitOffering(): BelongsTo
    {
        return $this->belongsTo(UnitOffering::class);
    }
}
