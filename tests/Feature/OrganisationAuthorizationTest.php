<?php

use App\Models\AuditLog;
use App\Models\Organisation;
use App\Models\OrganisationMember;
use App\Models\Project;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('organisation owners may manage their organisation', function () {
    $owner = User::factory()->create();
    $organisation = Organisation::factory()->create(['created_by' => $owner]);
    $organisation->members()->attach($owner, ['role' => OrganisationMember::RoleOwner]);

    expect($owner->can('update', $organisation))->toBeTrue()
        ->and($owner->can('delete', $organisation))->toBeTrue();
});

test('members may view but not manage their organisation', function () {
    $member = User::factory()->create();
    $organisation = Organisation::factory()->create();
    $organisation->members()->attach($member, ['role' => OrganisationMember::RoleMember]);

    expect($member->can('view', $organisation))->toBeTrue()
        ->and($member->can('update', $organisation))->toBeFalse()
        ->and($member->can('delete', $organisation))->toBeFalse();

    $this->withoutVite()->actingAs($member)
        ->get(route('organisations.settings', $organisation))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('organizations/Settings')
            ->where('can.update', false)
            ->where('can.delete', false));

    $this->actingAs($member)
        ->patch(route('organisations.update', $organisation), [
            'name' => 'Denied',
            'slug' => 'denied',
        ])
        ->assertForbidden();

    $this->actingAs($member)
        ->delete(route('organisations.destroy', $organisation))
        ->assertForbidden();
});

test('users cannot access another organisation', function () {
    $user = User::factory()->create();
    $organisation = Organisation::factory()->create();

    expect($user->can('view', $organisation))->toBeFalse();
});

test('organization settings expose workspace details and owners can update them', function () {
    $owner = User::factory()->create();
    $organisation = Organisation::factory()->create([
        'created_by' => $owner,
        'name' => 'Original organization',
        'slug' => 'original-organization',
    ]);
    $organisation->members()->attach($owner, ['role' => OrganisationMember::RoleOwner]);
    Project::factory()->count(2)->create(['organisation_id' => $organisation->id]);

    $this->withoutVite()->actingAs($owner)
        ->get(route('organisations.settings', $organisation))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('organizations/Settings')
            ->where('organization.slug', 'original-organization')
            ->has('organization.created_at')
            ->where('stats.members', 1)
            ->where('stats.projects', 2)
            ->where('can.update', true)
            ->where('can.delete', true));

    $this->actingAs($owner)
        ->patch(route('organisations.update', $organisation), [
            'name' => 'Updated organization',
            'slug' => 'updated-organization',
        ])
        ->assertRedirect();

    expect($organisation->fresh())
        ->name->toBe('Updated organization')
        ->slug->toBe('updated-organization')
        ->and(AuditLog::where('event', 'organisation.updated')->exists())->toBeTrue();
});

test('organization slugs must be valid and unique', function () {
    $owner = User::factory()->create();
    $organisation = Organisation::factory()->create(['created_by' => $owner]);
    $organisation->members()->attach($owner, ['role' => OrganisationMember::RoleOwner]);
    $otherOrganisation = Organisation::factory()->create(['slug' => 'already-used']);

    $this->actingAs($owner)
        ->patch(route('organisations.update', $organisation), [
            'name' => 'Organization',
            'slug' => 'Not a valid slug',
        ])
        ->assertInvalid('slug');

    $this->actingAs($owner)
        ->patch(route('organisations.update', $organisation), [
            'name' => 'Organization',
            'slug' => $otherOrganisation->slug,
        ])
        ->assertInvalid('slug');
});

test('owners can delete an organization and are switched to a remaining workspace', function () {
    $owner = User::factory()->create();
    $organisation = Organisation::factory()->create(['created_by' => $owner]);
    $organisation->members()->attach($owner, ['role' => OrganisationMember::RoleOwner]);
    $project = Project::factory()->create(['organisation_id' => $organisation->id]);
    $nextOrganisation = Organisation::factory()->create(['created_by' => $owner]);
    $nextOrganisation->members()->attach($owner, ['role' => OrganisationMember::RoleOwner]);

    $this->actingAs($owner)
        ->withSession(['current_organisation_id' => $organisation->id])
        ->delete(route('organisations.destroy', $organisation))
        ->assertRedirect(route('organisations.dashboard', $nextOrganisation))
        ->assertSessionHas('current_organisation_id', $nextOrganisation->id);

    $this->assertModelMissing($organisation);
    $this->assertModelMissing($project);

    $deletedAuditLog = AuditLog::where('event', 'organisation.deleted')->sole();

    expect($deletedAuditLog->organisation_id)->toBeNull()
        ->and($deletedAuditLog->metadata['name'])->toBe($organisation->name);
});

test('deleting the last organization clears the current workspace selection', function () {
    $owner = User::factory()->create();
    $organisation = Organisation::factory()->create(['created_by' => $owner]);
    $organisation->members()->attach($owner, ['role' => OrganisationMember::RoleOwner]);

    $this->actingAs($owner)
        ->withSession(['current_organisation_id' => $organisation->id])
        ->delete(route('organisations.destroy', $organisation))
        ->assertRedirect(route('dashboard'))
        ->assertSessionMissing('current_organisation_id');

    $this->assertModelMissing($organisation);
});
