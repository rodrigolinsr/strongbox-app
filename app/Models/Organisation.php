<?php

namespace App\Models;

use Database\Factories\OrganisationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property OrganisationMember $pivot */
#[Fillable(['name', 'slug', 'created_by'])]
class Organisation extends Model
{
    /** @use HasFactory<OrganisationFactory> */
    use HasFactory, HasUlids;

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsToMany<User, $this, OrganisationMember, 'pivot'>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'organisation_members')
            ->using(OrganisationMember::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    public function isOwner(User $user): bool
    {
        return $this->members()
            ->whereKey($user)
            ->wherePivot('role', OrganisationMember::RoleOwner)
            ->exists();
    }

    /**
     * @return HasMany<OrganisationInvitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(OrganisationInvitation::class);
    }

    /**
     * @return HasMany<Project, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /** @return HasMany<Agent, $this> */
    public function agents(): HasMany
    {
        return $this->hasMany(Agent::class);
    }

    /** @return HasMany<AgentService, $this> */
    public function agentServices(): HasMany
    {
        return $this->hasMany(AgentService::class);
    }

    /** @return HasMany<AgentCredential, $this> */
    public function agentCredentials(): HasMany
    {
        return $this->hasMany(AgentCredential::class);
    }

    /** @return HasMany<AgentRequestLog, $this> */
    public function agentRequestLogs(): HasMany
    {
        return $this->hasMany(AgentRequestLog::class);
    }

    public function ownerCount(): int
    {
        return $this->members()->wherePivot('role', OrganisationMember::RoleOwner)->count();
    }
}
