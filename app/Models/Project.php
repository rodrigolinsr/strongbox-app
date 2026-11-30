<?php

namespace App\Models;

use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description'])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory, HasUlids;

    /**
     * @return BelongsTo<Organisation, $this>
     */
    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    /**
     * @return BelongsToMany<User, $this, ProjectMember, 'pivot'>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_members')->using(ProjectMember::class)->withPivot('role')->withTimestamps();
    }

    /**
     * @return HasMany<Environment, $this>
     */
    public function environments(): HasMany
    {
        return $this->hasMany(Environment::class);
    }

    /** @return HasMany<ServiceToken, $this> */
    public function serviceTokens(): HasMany
    {
        return $this->hasMany(ServiceToken::class);
    }

    public function isOwner(User $user): bool
    {
        return $this->organisation->isOwner($user) || $this->members()->whereKey($user)->wherePivot('role', ProjectMember::RoleOwner)->exists();
    }

    public function canView(User $user): bool
    {
        return $this->organisation->members()->whereKey($user)->exists()
            && ($this->organisation->isOwner($user) || $this->members()->whereKey($user)->exists());
    }
}
