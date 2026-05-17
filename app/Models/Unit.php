<?php

namespace App\Models;

use Database\Factories\UnitFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
    /** @use HasFactory<UnitFactory> */
    use HasFactory;

    protected $fillable = ['programme_id', 'code', 'name', 'credit_hours'];

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    public function unitOfferings(): HasMany
    {
        return $this->hasMany(UnitOffering::class);
    }
}
