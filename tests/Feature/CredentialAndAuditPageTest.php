<?php

use App\Models\AuditLog;
use App\Models\Environment;
use App\Models\Organisation;
use App\Models\OrganisationMember;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\ServiceToken;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function credentialPageProject(): array
{
    $owner = User::factory()->create();
    $organisation = Organisation::factory()->create(['created_by' => $owner->id]);
    $organisation->members()->attach($owner, ['role' => OrganisationMember::RoleOwner]);
    $project = Project::factory()->create(['organisation_id' => $organisation->id]);

    return [$owner, $organisation, $project];
}

test('personal API tokens page lists active tokens and issues a token once', function () {
    $user = User::factory()->create();
    $active = $user->personalAccessTokens()->create(['name' => 'CLI', 'abilities' => ['*'], 'token_prefix' => 'sbx_active', 'token_hash' => hash('sha256', 'active')]);
    $user->personalAccessTokens()->create(['name' => 'Revoked', 'abilities' => ['*'], 'token_prefix' => 'sbx_revoked', 'token_hash' => hash('sha256', 'revoked'), 'revoked_at' => now()]);

    $this->withoutVite()->actingAs($user)->get(route('api-tokens.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page->component('settings/ApiTokens')->has('tokens', 1)->where('tokens.0.id', $active->id));

    $this->actingAs($user)->post(route('api-tokens.store'), ['name' => 'Laptop'])->assertRedirect(route('api-tokens.index'));

    expect($user->personalAccessTokens()->where('name', 'Laptop')->exists())->toBeTrue();
});

test('service tokens are scoped to project owners and audit their lifecycle', function () {
    [$owner, $organisation, $project] = credentialPageProject();
    $environment = Environment::factory()->create(['project_id' => $project->id, 'name' => 'Production']);
    $member = User::factory()->create();
    $organisation->members()->attach($member, ['role' => OrganisationMember::RoleMember]);
    $project->members()->attach($member, ['role' => ProjectMember::RoleViewer]);

    $this->withoutVite()->actingAs($member)->get(route('organisations.projects.service-tokens.index', [$organisation, $project]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/ServiceTokens')
            ->where('canManageTokens', false)
            ->has('environments', 1)
            ->where('environments.0.id', $environment->id));

    $this->actingAs($member)->post(route('organisations.projects.service-tokens.store', [$organisation, $project]), ['name' => 'Denied', 'ability' => 'read'])->assertForbidden();
    $this->actingAs($owner)->post(route('organisations.projects.service-tokens.store', [$organisation, $project]), ['name' => 'Deploy', 'environment_id' => $environment->id, 'ability' => 'read-write'])->assertRedirect();

    $token = ServiceToken::query()->where('name', 'Deploy')->firstOrFail();
    expect($token->environment_id)->toBe($environment->id);
    $this->actingAs($owner)->delete(route('organisations.projects.service-tokens.destroy', [$organisation, $project, $token]))->assertRedirect();

    expect($token->fresh()->revoked_at)->not->toBeNull()
        ->and(AuditLog::query()->where('event', 'service_token.created')->exists())->toBeTrue()
        ->and(AuditLog::query()->where('event', 'service_token.revoked')->exists())->toBeTrue();
});

test('audit logs are isolated by organisation and project scope', function () {
    [$owner, $organisation, $project] = credentialPageProject();
    $otherProject = Project::factory()->create(['organisation_id' => $organisation->id]);
    $environment = Environment::factory()->create(['project_id' => $project->id]);
    $otherOrganisation = Organisation::factory()->create();
    AuditLog::create(['organisation_id' => $organisation->id, 'actor_id' => $owner->id, 'event' => 'project.updated', 'subject_type' => Project::class, 'subject_id' => $project->id]);
    AuditLog::create(['organisation_id' => $organisation->id, 'actor_id' => $owner->id, 'event' => 'secret.updated', 'metadata' => ['environment_id' => $environment->id]]);
    AuditLog::create(['organisation_id' => $organisation->id, 'actor_id' => $owner->id, 'event' => 'project.updated', 'subject_type' => Project::class, 'subject_id' => $otherProject->id]);
    AuditLog::create(['organisation_id' => $otherOrganisation->id, 'actor_id' => $owner->id, 'event' => 'other.organisation']);

    $this->withoutVite()->actingAs($owner)->get(route('organisations.audit-log.index', $organisation))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page->component('AuditLog')->has('entries', 3));
    $this->withoutVite()->actingAs($owner)->get(route('organisations.projects.audit-log.index', [$organisation, $project]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page->component('AuditLog')->has('entries', 2)->where('project.id', $project->id));
});
