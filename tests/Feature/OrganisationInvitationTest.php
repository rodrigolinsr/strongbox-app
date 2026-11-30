<?php

use App\Actions\ManageOrganisationInvitation;
use App\Models\AuditLog;
use App\Models\Organisation;
use App\Models\OrganisationInvitation;
use App\Models\OrganisationMember;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function organisationWithOwner(): array
{
    $owner = User::factory()->create();
    $organisation = Organisation::factory()->create(['created_by' => $owner]);
    $organisation->members()->attach($owner, ['role' => OrganisationMember::RoleOwner]);

    return [$organisation, $owner];
}

test('expired invitations cannot be accepted', function () {
    [$organisation, $owner] = organisationWithOwner();
    $invitation = OrganisationInvitation::create([
        'organisation_id' => $organisation->id,
        'invited_by' => $owner->id,
        'email' => 'new@example.com',
        'role' => OrganisationMember::RoleMember,
        'token_hash' => hash('sha256', 'expired-token'),
        'expires_at' => now()->subSecond(),
    ]);

    $this->postJson(route('organisation-invitations.accept'), ['token' => 'expired-token', 'name' => 'New User', 'password' => 'password', 'password_confirmation' => 'password'])
        ->assertGone();

    expect($invitation->fresh()->accepted_at)->toBeNull();
});

test('invitations are single use', function () {
    [$organisation, $owner] = organisationWithOwner();
    app(ManageOrganisationInvitation::class)->create($organisation, $owner, 'new@example.com');
    $token = 'single-use-token';
    OrganisationInvitation::query()->latest()->first()->update(['token_hash' => hash('sha256', $token)]);

    $payload = ['token' => $token, 'name' => 'New User', 'password' => 'password', 'password_confirmation' => 'password'];
    $this->postJson(route('organisation-invitations.accept'), $payload)->assertSuccessful();
    $this->postJson(route('organisation-invitations.accept'), $payload)->assertGone();

    expect(User::where('email', 'new@example.com')->count())->toBe(1);
});

test('authenticated users must match the invited email', function () {
    [$organisation, $owner] = organisationWithOwner();
    $token = 'email-mismatch-token';
    OrganisationInvitation::create([
        'organisation_id' => $organisation->id,
        'invited_by' => $owner->id,
        'email' => 'invited@example.com',
        'role' => OrganisationMember::RoleMember,
        'token_hash' => hash('sha256', $token),
        'expires_at' => now()->addHours(72),
    ]);

    $this->actingAs(User::factory()->create(['email' => 'other@example.com']))
        ->postJson(route('organisation-invitations.accept'), ['token' => $token])
        ->assertForbidden();
});

test('only owners can create or revoke invitations', function () {
    [$organisation, $owner] = organisationWithOwner();
    $member = User::factory()->create();
    $organisation->members()->attach($member, ['role' => OrganisationMember::RoleMember]);

    $this->actingAs($member)->postJson(route('organisations.invitations.store', $organisation), ['email' => 'invitee@example.com'])->assertForbidden();

    $response = $this->actingAs($owner)->postJson(route('organisations.invitations.store', $organisation), ['email' => 'invitee@example.com']);
    $response->assertCreated()->assertJsonPath('url', fn (string $url): bool => str_contains($url, 'organisation-invitations/'));
    expect(AuditLog::where('event', 'organisation.invitation.created')->exists())->toBeTrue();

    $invitation = OrganisationInvitation::firstOrFail();
    $this->actingAs($member)->deleteJson(route('organisations.invitations.destroy', [$organisation, $invitation]))->assertForbidden();
});

test('the members page exposes membership dates and active invitations only to owners', function () {
    [$organisation, $owner] = organisationWithOwner();
    $member = User::factory()->create();
    $organisation->members()->attach($member, ['role' => OrganisationMember::RoleMember]);
    $activeInvitation = OrganisationInvitation::create([
        'organisation_id' => $organisation->id,
        'invited_by' => $owner->id,
        'email' => 'pending@example.com',
        'role' => OrganisationMember::RoleMember,
        'token_hash' => hash('sha256', 'active-invitation'),
        'expires_at' => now()->addDay(),
    ]);
    OrganisationInvitation::create([
        'organisation_id' => $organisation->id,
        'invited_by' => $owner->id,
        'email' => 'expired@example.com',
        'role' => OrganisationMember::RoleMember,
        'token_hash' => hash('sha256', 'expired-invitation'),
        'expires_at' => now()->subDay(),
    ]);

    $this->withoutVite()->actingAs($owner)->get(route('organisations.members.index', $organisation))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('organizations/Members')
            ->where('canManageMembers', true)
            ->has('members', 2)
            ->has('members.0.joined_at')
            ->has('invitations', 1)
            ->where('invitations.0.id', $activeInvitation->id)
            ->has('invitations.0.created_at'));

    $this->withoutVite()->actingAs($member)->get(route('organisations.members.index', $organisation))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('organizations/Members')
            ->where('canManageMembers', false)
            ->has('invitations', 0));
});

test('owners can change roles revoke invitations and remove organization access', function () {
    [$organisation, $owner] = organisationWithOwner();
    $member = User::factory()->create();
    $organisation->members()->attach($member, ['role' => OrganisationMember::RoleMember]);
    $project = Project::factory()->create(['organisation_id' => $organisation->id]);
    $project->members()->attach($member, ['role' => ProjectMember::RoleMember]);
    $invitation = OrganisationInvitation::create([
        'organisation_id' => $organisation->id,
        'invited_by' => $owner->id,
        'email' => 'pending@example.com',
        'role' => OrganisationMember::RoleMember,
        'token_hash' => hash('sha256', 'revoked-invitation'),
        'expires_at' => now()->addDay(),
    ]);

    $this->actingAs($owner)
        ->patch(route('organisations.members.update', [$organisation, $member]), ['role' => OrganisationMember::RoleOwner])
        ->assertRedirect();

    expect($organisation->members()->whereKey($member)->firstOrFail()->pivot->role)
        ->toBe(OrganisationMember::RoleOwner);

    $this->actingAs($owner)
        ->delete(route('organisations.invitations.destroy', [$organisation, $invitation]))
        ->assertRedirect();

    expect($invitation->fresh()->revoked_at)->not->toBeNull();

    $this->actingAs($owner)
        ->delete(route('organisations.members.destroy', [$organisation, $member]))
        ->assertRedirect();

    expect($organisation->members()->whereKey($member)->exists())->toBeFalse()
        ->and($project->members()->whereKey($member)->exists())->toBeFalse()
        ->and(AuditLog::where('event', 'organisation.member.role_updated')->exists())->toBeTrue()
        ->and(AuditLog::where('event', 'organisation.invitation.revoked')->exists())->toBeTrue()
        ->and(AuditLog::where('event', 'organisation.member.removed')->exists())->toBeTrue();
});

test('members and people with active invitations cannot be invited again', function () {
    [$organisation, $owner] = organisationWithOwner();
    $member = User::factory()->create();
    $organisation->members()->attach($member, ['role' => OrganisationMember::RoleMember]);

    $this->actingAs($owner)
        ->post(route('organisations.invitations.store', $organisation), ['email' => $member->email])
        ->assertSessionHasErrors('email');

    $this->actingAs($owner)
        ->post(route('organisations.invitations.store', $organisation), ['email' => 'pending@example.com'])
        ->assertRedirect();

    $this->actingAs($owner)
        ->post(route('organisations.invitations.store', $organisation), ['email' => 'PENDING@example.com'])
        ->assertSessionHasErrors('email');

    expect(OrganisationInvitation::where('email', 'pending@example.com')->count())->toBe(1);
});

test('the last owner cannot be removed or demoted', function () {
    [$organisation, $owner] = organisationWithOwner();

    $this->actingAs($owner)->deleteJson(route('organisations.members.destroy', [$organisation, $owner]))->assertUnprocessable();
    $this->actingAs($owner)->patchJson(route('organisations.members.update', [$organisation, $owner]), ['role' => OrganisationMember::RoleMember])->assertUnprocessable();

    expect($organisation->isOwner($owner))->toBeTrue();
});
