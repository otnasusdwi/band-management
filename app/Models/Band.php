<?php

namespace App\Models;

use Database\Factories\BandFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['management_id', 'name'])]
class Band extends Model
{
    /** @use HasFactory<BandFactory> */
    use HasFactory;

    public function management(): BelongsTo
    {
        return $this->belongsTo(Management::class);
    }

    public function bandMembers(): HasMany
    {
        return $this->hasMany(BandMember::class);
    }

    public function scopeForManagement(Builder $query, Management|int $management): Builder
    {
        return $query->where('management_id', $management instanceof Management ? $management->id : $management);
    }
}
