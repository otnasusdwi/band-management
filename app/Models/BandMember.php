<?php

namespace App\Models;

use Database\Factories\BandMemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['band_id', 'management_member_id', 'position'])]
class BandMember extends Model
{
    /** @use HasFactory<BandMemberFactory> */
    use HasFactory;

    public function band(): BelongsTo
    {
        return $this->belongsTo(Band::class);
    }

    public function managementMember(): BelongsTo
    {
        return $this->belongsTo(ManagementMember::class);
    }
}
