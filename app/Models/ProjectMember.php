<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;

/**
 * @property string $role
 * @property Carbon|null $created_at
 */
class ProjectMember extends Pivot
{
    public const string RoleOwner = 'owner';

    public const string RoleMember = 'member';

    public const string RoleViewer = 'viewer';
}
