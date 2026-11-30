<?php

use App\Models\AuditLog;
use App\Models\Environment;
use App\Models\Organisation;
use App\Models\OrganisationMember;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Secret;
use App\Models\User;
use App\Services\SecretService;

function secretProject(string $role = OrganisationMember::RoleOwner): array
{
    $user = User::factory()->create();
    $organisation = Organisation::factory()->create(['created_by' => $user]);
    $organisation->members()->attach($user, ['role' => $role]);
    $project = Project::factory()->create(['organisation_id' => $organisation->id]);
    $environment = Environment::factory()->create(['project_id' => $project->id]);

    return [$user, $organisation, $project, $environment];
}

test('owners create, rotate, reveal, list metadata and audit secrets without serializing plaintext', function () {
    [$user, $organisation, $project, $environment] = secretProject();
    $base = [$organisation, $project, $environment];

    $this->actingAs($user)->post(route('organisations.projects.environments.secrets.store', $base), ['key' => 'DATABASE_URL', 'value' => 'postgres://plaintext'])->assertRedirect();
    $secret = Secret::firstOrFail();
    expect($secret->versions()->firstOrFail()->ciphertext)->not->toContain('postgres://plaintext');

    $this->actingAs($user)->patch(route('organisations.projects.environments.secrets.update', [...$base, $secret]), ['value' => 'postgres://rotated'])->assertRedirect();
    $this->actingAs($user)->post(route('organisations.projects.environments.secrets.reveal', [...$base, $secret]))->assertSuccessful()->assertJsonPath('data.value', 'postgres://rotated');
    $this->actingAs($user)->getJson(route('organisations.projects.environments.secrets.index', $base))->assertSuccessful()->assertJsonMissing(['ciphertext', 'nonce', 'value', 'postgres://rotated']);
    $this->actingAs($user)->getJson(route('organisations.projects.environments.secrets.versions', [...$base, $secret]))->assertSuccessful()->assertJsonMissing(['ciphertext', 'nonce']);

    expect($secret->fresh()->current_version)->toBe(2)
        ->and(AuditLog::whereIn('event', ['secret.created', 'secret.updated', 'secret.revealed'])->count())->toBe(3);
});

test('viewers cannot write while members can reveal secrets and scoped bindings reject cross tenant secrets', function () {
    [$owner, $organisation, $project, $environment] = secretProject();
    $member = User::factory()->create();
    $organisation->members()->attach($member, ['role' => OrganisationMember::RoleMember]);
    $project->members()->attach($member, ['role' => ProjectMember::RoleViewer]);
    $secret = app(SecretService::class)->create($environment, 'DATABASE_URL', 'postgres://secret', $owner);
    [$otherOwner, $otherOrganisation, $otherProject, $otherEnvironment] = secretProject();

    $this->actingAs($member)->postJson(route('organisations.projects.environments.secrets.store', [$organisation, $project, $environment]), ['key' => 'NOPE', 'value' => 'nope'])->assertForbidden();
    $this->actingAs($member)->postJson(route('organisations.projects.environments.secrets.reveal', [$organisation, $project, $environment, $secret]))->assertSuccessful();
    $this->actingAs($otherOwner)->getJson(route('organisations.projects.environments.secrets.versions', [$otherOrganisation, $otherProject, $otherEnvironment, $secret]))->assertNotFound();
});

test('secret validation rejects invalid keys and empty values', function () {
    [$user, $organisation, $project, $environment] = secretProject();
    $this->actingAs($user)->post(route('organisations.projects.environments.secrets.store', [$organisation, $project, $environment]), ['key' => 'not-valid', 'value' => ''])->assertInvalid(['key', 'value']);
});

test('the versioned JSON API returns metadata and never ciphertext', function () {
    [$user, $organisation, $project, $environment] = secretProject();
    $secret = Secret::factory()->create(['environment_id' => $environment->id]);

    $this->actingAs($user)->getJson("/api/v1/organisations/{$organisation->id}/projects/{$project->id}/environments/{$environment->id}/secrets")
        ->assertSuccessful()
        ->assertJsonPath('data.0.id', $secret->id)
        ->assertJsonMissing(['ciphertext', 'nonce', 'value']);
});
