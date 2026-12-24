<?php

namespace App\Models;

use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use Database\Factories\ManagementMemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['management_id', 'user_id', 'role', 'status', 'approved_by', 'approved_at'])]
class ManagementMember extends Model
{
    /** @use HasFactory<ManagementMemberFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'role' => MemberRole::class,
            'status' => MemberStatus::class,
            'approved_at' => 'datetime',
        ];
    }

    public function management(): BelongsTo
    {
        return $this->belongsTo(Management::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function bandMembers(): HasMany
    {
        return $this->hasMany(BandMember::class);
    }

    public function scopeForManagement(Builder $query, Management|int $management): Builder
    {
        return $query->where('management_id', $management instanceof Management ? $management->id : $management);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', MemberStatus::Active);
    }

    public function isActive(): bool
    {
        return $this->status === MemberStatus::Active;
    }

    public function isManager(): bool
    {
        return $this->role === MemberRole::Manager;
    }
}
