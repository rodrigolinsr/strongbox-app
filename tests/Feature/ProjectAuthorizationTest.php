<?php

use App\Models\AuditLog;
use App\Models\Environment;
use App\Models\Organisation;
use App\Models\OrganisationMember;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function organisationWithRole(string $role = OrganisationMember::RoleOwner): array
{
    $user = User::factory()->create();
    $organisation = Organisation::factory()->create(['created_by' => $user]);
    $organisation->members()->attach($user, ['role' => $role]);

    return [$organisation, $user];
}

test('organisation owners implicitly own every project while other organisation members require a project role', function () {
    [$organisation, $organisationOwner] = organisationWithRole();
    $project = Project::factory()->create(['organisation_id' => $organisation->id]);
    $member = User::factory()->create();
    $organisation->members()->attach($member, ['role' => OrganisationMember::RoleMember]);

    expect($organisationOwner->can('view', $project))->toBeTrue()
        ->and($organisationOwner->can('update', $project))->toBeTrue()
        ->and($member->can('view', $project))->toBeFalse();

    $project->members()->attach($member, ['role' => ProjectMember::RoleViewer]);

    expect($member->can('view', $project))->toBeTrue()
        ->and($member->can('update', $project))->toBeFalse()
        ->and($member->can('manageMembers', $project))->toBeFalse();
});

test('only organisation owners create and delete projects and project owners manage members', function () {
    [$organisation, $organisationOwner] = organisationWithRole();
    $project = Project::factory()->create(['organisation_id' => $organisation->id]);
    $projectOwner = User::factory()->create();
    $projectMember = User::factory()->create();
    $organisation->members()->attach([$projectOwner->id => ['role' => OrganisationMember::RoleMember], $projectMember->id => ['role' => OrganisationMember::RoleMember]]);
    $project->members()->attach([$projectOwner->id => ['role' => ProjectMember::RoleOwner], $projectMember->id => ['role' => ProjectMember::RoleMember]]);

    $this->actingAs($projectMember)->post(route('organisations.projects.store', $organisation), ['name' => 'Denied'])->assertForbidden();
    $this->actingAs($organisationOwner)->post(route('organisations.projects.store', $organisation), ['name' => 'Created'])->assertRedirect();
    $this->actingAs($projectMember)->delete(route('organisations.projects.destroy', [$organisation, $project]))->assertForbidden();
    $this->actingAs($projectOwner)->post(route('organisations.projects.members.store', [$organisation, $project]), ['user_id' => $organisationOwner->id, 'role' => ProjectMember::RoleViewer])->assertRedirect();
    $this->actingAs($projectMember)->post(route('organisations.projects.members.store', [$organisation, $project]), ['user_id' => $organisationOwner->id, 'role' => ProjectMember::RoleViewer])->assertForbidden();
    $this->actingAs($projectOwner)->patch(route('organisations.projects.members.update', [$organisation, $project, $organisationOwner]), ['role' => ProjectMember::RoleMember])->assertRedirect();

    expect($project->members()->whereKey($organisationOwner)->firstOrFail()->pivot->role)->toBe(ProjectMember::RoleMember);

    $this->actingAs($projectOwner)->delete(route('organisations.projects.members.destroy', [$organisation, $project, $organisationOwner]))->assertRedirect();

    expect(AuditLog::where('event', 'project.created')->exists())->toBeTrue()
        ->and(AuditLog::where('event', 'project.member.added')->exists())->toBeTrue()
        ->and(AuditLog::where('event', 'project.member.role_updated')->exists())->toBeTrue()
        ->and(AuditLog::where('event', 'project.member.removed')->exists())->toBeTrue()
        ->and($project->members()->whereKey($organisationOwner)->exists())->toBeFalse();
});

test('only project owners manage environments while every project role may view them', function (string $role, bool $mayCreate) {
    [$organisation] = organisationWithRole();
    $project = Project::factory()->create(['organisation_id' => $organisation->id]);
    $user = User::factory()->create();
    $organisation->members()->attach($user, ['role' => OrganisationMember::RoleMember]);
    $project->members()->attach($user, ['role' => $role]);

    $this->withoutVite()->actingAs($user)->get(route('organisations.projects.environments.index', [$organisation, $project]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page->component('projects/Environments')->where('canManageEnvironments', $mayCreate));

    $response = $this->actingAs($user)->post(route('organisations.projects.environments.store', [$organisation, $project]), ['name' => 'Production']);
    $mayCreate ? $response->assertRedirect() : $response->assertForbidden();
})->with([
    'owner' => [ProjectMember::RoleOwner, true],
    'member' => [ProjectMember::RoleMember, false],
    'viewer' => [ProjectMember::RoleViewer, false],
]);

test('conventional project pages expose their required Inertia props', function () {
    [$organisation, $organisationOwner] = organisationWithRole();
    $project = Project::factory()->create(['organisation_id' => $organisation->id, 'description' => 'Initial description']);
    $projectMember = User::factory()->create();
    $organisation->members()->attach($projectMember, ['role' => OrganisationMember::RoleMember]);
    $project->members()->attach($projectMember, ['role' => ProjectMember::RoleMember]);
    Environment::factory()->count(2)->create(['project_id' => $project->id]);

    $this->withoutVite()->actingAs($organisationOwner)->get(route('organisations.projects.index', $organisation))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/Index')
            ->has('organization')
            ->has('projects', 1)
            ->where('projects.0.description', $project->description)
            ->where('projects.0.environment_count', 2)
            ->where('projects.0.member_count', 1)
            ->where('projects.0.can.update', true)
            ->where('canCreateProjects', true));
    $this->withoutVite()->actingAs($projectMember)->get(route('organisations.projects.settings', [$organisation, $project]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/Settings')
            ->has('organization')
            ->where('project.description', 'Initial description')
            ->where('can.update', false)
            ->where('can.delete', false));
    $this->withoutVite()->actingAs($projectMember)->get(route('organisations.projects.members.index', [$organisation, $project]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/Members')
            ->has('members', 1)
            ->where('members.0.id', $projectMember->id)
            ->where('members.0.is_current_user', true)
            ->has('members.0.joined_at')
            ->where('canManageMembers', false)
            ->has('organisationMembers', 0));
    $this->withoutVite()->actingAs($organisationOwner)->get(route('organisations.projects.members.index', [$organisation, $project]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/Members')
            ->where('canManageMembers', true)
            ->has('organisationMembers', 2));
    $this->withoutVite()->actingAs($projectMember)->get(route('organisations.projects.show', [$organisation, $project]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page->component('projects/Overview')->has('environments')->has('activity')->has('memberCount')->has('tokenCount'));
});

test('project owners can update project details and delete the project', function () {
    [$organisation, $owner] = organisationWithRole();
    $project = Project::factory()->create(['organisation_id' => $organisation->id]);

    $this->actingAs($owner)->patch(route('organisations.projects.update', [$organisation, $project]), [
        'name' => 'Updated project',
        'description' => 'Credentials for the booking platform.',
    ])->assertRedirect();

    expect($project->fresh())
        ->name->toBe('Updated project')
        ->description->toBe('Credentials for the booking platform.')
        ->and(AuditLog::where('event', 'project.updated')->exists())->toBeTrue();

    $this->actingAs($owner)->delete(route('organisations.projects.destroy', [$organisation, $project]))
        ->assertRedirect(route('organisations.projects.index', $organisation));

    $this->assertModelMissing($project);
    expect(AuditLog::where('event', 'project.deleted')->exists())->toBeTrue();
});

test('cross organisation route substitutions return not found and cannot alter resources', function () {
    [$organisation, $owner] = organisationWithRole();
    $project = Project::factory()->create(['organisation_id' => $organisation->id]);
    $environment = Environment::factory()->create(['project_id' => $project->id]);
    [$otherOrganisation, $otherOwner] = organisationWithRole();

    $this->actingAs($owner)->get(route('organisations.projects.settings', [$otherOrganisation, $project]))->assertNotFound();
    $this->actingAs($otherOwner)->delete(route('organisations.projects.environments.destroy', [$otherOrganisation, $project, $environment]))->assertNotFound();

    expect($environment->fresh())->not->toBeNull();
});
