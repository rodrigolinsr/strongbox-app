<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;

/**
 * @property string $role
 * @property Carbon|null $created_at
 */
class OrganisationMember extends Pivot
{
    public const string RoleOwner = 'owner';

    public const string RoleMember = 'member';
}
