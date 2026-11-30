<?php

namespace App\Actions;

use App\Models\Organisation;
use App\Models\OrganisationInvitation;
use App\Models\OrganisationMember;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ManageOrganisationInvitation
{
    public function __construct(private AuditLogService $auditLogs) {}

    /** @return array{invitation: OrganisationInvitation, token: string} */
    public function create(Organisation $organisation, User $inviter, string $email): array
    {
        $token = Str::random(64);
        $invitation = OrganisationInvitation::create([
            'organisation_id' => $organisation->id,
            'invited_by' => $inviter->id,
            'email' => Str::lower($email),
            'role' => OrganisationMember::RoleMember,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addHours(72),
        ]);

        $this->auditLogs->record('organisation.invitation.created', $organisation, $inviter, $invitation, ['email' => $invitation->email]);

        return compact('invitation', 'token');
    }

    public function revoke(OrganisationInvitation $invitation, User $actor): void
    {
        if ($invitation->revoked_at === null && $invitation->accepted_at === null) {
            $invitation->update(['revoked_at' => now()]);
            $this->auditLogs->record('organisation.invitation.revoked', $invitation->organisation, $actor, $invitation);
        }
    }

    public function findUsable(string $token): ?OrganisationInvitation
    {
        $invitation = OrganisationInvitation::query()->where('token_hash', hash('sha256', $token))->with('organisation')->first();

        return $invitation?->isUsable() ? $invitation : null;
    }

    /** @param array{name?: string, password?: string} $newUser */
    public function accept(string $token, ?User $authenticatedUser, array $newUser): User
    {
        return DB::transaction(function () use ($token, $authenticatedUser, $newUser): User {
            $invitation = OrganisationInvitation::where('token_hash', hash('sha256', $token))->lockForUpdate()->firstOrFail();

            abort_unless($invitation->isUsable(), 410, 'This invitation is no longer valid.');

            if ($authenticatedUser !== null) {
                abort_unless(Str::lower($authenticatedUser->email) === $invitation->email, 403, 'Your email does not match this invitation.');
                $user = $authenticatedUser;
            } else {
                abort_if(User::where('email', $invitation->email)->exists(), 403, 'Sign in with the invited email to accept this invitation.');
                $user = User::create(['name' => $newUser['name'] ?? '', 'email' => $invitation->email, 'password' => $newUser['password'] ?? '']);
            }

            $invitation->organisation->members()->syncWithoutDetaching([$user->id => ['role' => $invitation->role]]);
            $invitation->update(['accepted_at' => now()]);
            $this->auditLogs->record('organisation.invitation.accepted', $invitation->organisation, $user, $invitation);

            return $user;
        });
    }
}
