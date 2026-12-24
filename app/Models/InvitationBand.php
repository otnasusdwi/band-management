<?php

namespace App\Models;

use Database\Factories\InvitationBandFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['invitation_id', 'band_id', 'position'])]
class InvitationBand extends Model
{
    /** @use HasFactory<InvitationBandFactory> */
    use HasFactory;

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    public function band(): BelongsTo
    {
        return $this->belongsTo(Band::class);
    }
}
