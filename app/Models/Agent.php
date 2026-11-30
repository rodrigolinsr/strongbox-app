<?php

namespace App\Models;

use Database\Factories\AgentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'disabled_at'])]
class Agent extends Model
{
    /** @use HasFactory<AgentFactory> */
    use HasFactory, HasUlids;

    /** @return BelongsTo<Organisation, $this> */
    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    /** @return HasMany<AgentToken, $this> */
    public function tokens(): HasMany
    {
        return $this->hasMany(AgentToken::class);
    }

    /** @return BelongsToMany<AgentService, $this> */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(AgentService::class, 'agent_service_grants');
    }

    protected function casts(): array
    {
        return ['disabled_at' => 'datetime'];
    }
}
