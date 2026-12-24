<?php

namespace App\Models;

use App\Enums\ManagementStatus;
use Database\Factories\ManagementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'status'])]
class Management extends Model
{
    /** @use HasFactory<ManagementFactory> */
    use HasFactory;

    // "management" dianggap uncountable oleh inflector Laravel.
    protected $table = 'managements';

    protected function casts(): array
    {
        return [
            'status' => ManagementStatus::class,
        ];
    }

    public function bands(): HasMany
    {
        return $this->hasMany(Band::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(ManagementMember::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    public function isActive(): bool
    {
        return $this->status === ManagementStatus::Active;
    }
}
