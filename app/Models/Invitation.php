<?php

namespace App\Models;

use App\Enums\InvitationStatus;
use App\Enums\MemberRole;
use Database\Factories\InvitationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['management_id', 'email', 'role', 'token_hash', 'status', 'invited_by', 'expires_at', 'accepted_at'])]
#[Hidden(['token_hash'])]
class Invitation extends Model
{
    /** @use HasFactory<InvitationFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'role' => MemberRole::class,
            'status' => InvitationStatus::class,
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function management(): BelongsTo
    {
        return $this->belongsTo(Management::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function invitationBands(): HasMany
    {
        return $this->hasMany(InvitationBand::class);
    }

    public function scopeForManagement(Builder $query, Management|int $management): Builder
    {
        return $query->where('management_id', $management instanceof Management ? $management->id : $management);
    }

    /**
     * Buat token mentah untuk dikirim lewat email; yang disimpan hanya hash-nya.
     */
    public static function generateToken(): string
    {
        return Str::random(64);
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public function isUsable(): bool
    {
        return $this->status === InvitationStatus::Pending && $this->expires_at->isFuture();
    }
}
