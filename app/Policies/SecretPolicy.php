<?php

namespace App\Policies;

use App\Models\Environment;
use App\Models\Secret;
use App\Models\User;

class SecretPolicy
{
    public function viewAny(User $user, Environment $environment): bool
    {
        return $environment->project->canView($user);
    }

    public function view(User $user, Secret $secret): bool
    {
        return $secret->environment->project->canView($user);
    }

    public function create(User $user, Environment $environment): bool
    {
        return $this->write($user, $environment);
    }

    public function update(User $user, Secret $secret): bool
    {
        return $this->create($user, $secret->environment);
    }

    public function delete(User $user, Secret $secret): bool
    {
        return $this->write($user, $secret->environment);
    }

    public function reveal(User $user, Secret $secret): bool
    {
        return $this->view($user, $secret);
    }

    public function write(User $user, Environment $environment): bool
    {
        return $environment->project->canView($user)
            && ! $environment->project->members()->whereKey($user)->wherePivot('role', 'viewer')->exists();
    }
}
