<?php

namespace App\Models;

use Database\Factories\UnitOfferingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnitOffering extends Model
{
    /** @use HasFactory<UnitOfferingFactory> */
    use HasFactory;

    protected $fillable = ['unit_id', 'semester_id', 'lecturer_id', 'status', 'rejection_reason'];

    public const STATUSES = ['open', 'submitted', 'approved', 'published'];

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function isSubmitted(): bool
    {
        return $this->status === 'submitted';
    }

    public function isLocked(): bool
    {
        return $this->status !== 'open';
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }
}
