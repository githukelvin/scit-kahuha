<?php

namespace App\Models;

use Database\Factories\ProgrammeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Programme extends Model
{
    /** @use HasFactory<ProgrammeFactory> */
    use HasFactory;

    protected $fillable = ['code', 'name', 'type', 'duration_semesters'];

    public const TYPES = ['diploma', 'btech'];

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }
}
