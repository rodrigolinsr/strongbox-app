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

function webSecretScope(string $role = ProjectMember::RoleMember): array
{
    $owner = User::factory()->create();
    $organisation = Organisation::factory()->create(['created_by' => $owner]);
    $organisation->members()->attach($owner, ['role' => OrganisationMember::RoleOwner]);
    $project = Project::factory()->create(['organisation_id' => $organisation->id]);
    $environment = Environment::factory()->create(['project_id' => $project->id]);
    $user = User::factory()->create();
    $organisation->members()->attach($user, ['role' => OrganisationMember::RoleMember]);
    $project->members()->attach($user, ['role' => $role]);

    return [$user, $organisation, $project, $environment];
}

test('members manage secrets and version metadata is attributed', function () {
    [$member, $organisation, $project, $environment] = webSecretScope();
    $base = [$organisation, $project, $environment];

    $this->actingAs($member)->post(route('organisations.projects.environments.secrets.store', $base), [
        'key' => 'APP_KEY', 'value' => 'first', 'description' => 'Application key', 'change_note' => 'Initial import',
    ])->assertRedirect();
    $secret = Secret::firstOrFail();
    $this->actingAs($member)->patch(route('organisations.projects.environments.secrets.update', [...$base, $secret]), [
        'value' => 'second', 'description' => 'Rotated application key', 'change_note' => 'Rotation',
    ])->assertRedirect();

    $this->actingAs($member)
        ->getJson(route('organisations.projects.environments.secrets.versions', [...$base, $secret]))
        ->assertSuccessful()
        ->assertJsonPath('data.0.actor', $member->name)
        ->assertJsonPath('data.0.action', 'Version 2')
        ->assertJsonPath('data.1.actor', $member->name)
        ->assertJsonPath('data.1.action', 'Version 1');

    expect($secret->fresh()->description)->toBe('Rotated application key')
        ->and($secret->fresh()->created_by)->toBe($member->id)
        ->and($secret->fresh()->updated_by)->toBe($member->id)
        ->and($secret->fresh()->versions()->latest('version')->firstOrFail())
        ->actor_type->toBe(User::class)
        ->and($secret->fresh()->versions()->latest('version')->firstOrFail()->actor_id)->toBe($member->id)
        ->and($secret->fresh()->versions()->latest('version')->firstOrFail()->change_note)->toBe('Rotation');

    $this->actingAs($member)->delete(route('organisations.projects.environments.secrets.destroy', [...$base, $secret]))->assertRedirect();
});

test('viewers can reveal copy export and view Inertia secret pages but cannot write or import', function () {
    [$viewer, $organisation, $project, $environment] = webSecretScope(ProjectMember::RoleViewer);
    $secret = app(SecretService::class)->create($environment, 'DATABASE_URL', 'postgres://secret', $viewer);
    $base = [$organisation, $project, $environment];

    $this->withoutVite()->actingAs($viewer)->get(route('organisations.projects.environments.secrets.index', $base))->assertSuccessful()->assertInertia(fn ($page) => $page->component('projects/Secrets'));
    $this->withoutVite()->actingAs($viewer)->get(route('organisations.projects.environments.secrets.versions', [...$base, $secret]))->assertSuccessful()->assertInertia(fn ($page) => $page->component('projects/SecretHistory'));
    $this->actingAs($viewer)->post(route('organisations.projects.environments.secrets.reveal', [...$base, $secret]))->assertSuccessful()->assertJsonPath('data.value', 'postgres://secret');
    $this->actingAs($viewer)->post(route('organisations.projects.environments.secrets.copy', [...$base, $secret]))->assertSuccessful()->assertJsonPath('data.recorded', true);
    $this->actingAs($viewer)->get(route('organisations.projects.environments.secrets.export', [...$base, 'format' => 'dotenv']))->assertSuccessful()->assertSee('DATABASE_URL="postgres://secret"', false);
    $this->actingAs($viewer)->postJson(route('organisations.projects.environments.secrets.store', $base), ['key' => 'NOPE', 'value' => 'nope'])->assertForbidden();
    $this->actingAs($viewer)->postJson(route('organisations.projects.environments.secrets.import', $base), ['contents' => 'NOPE=nope'])->assertForbidden();

    expect(AuditLog::where('event', 'secret.copied')->where('subject_id', $secret->id)->exists())->toBeTrue();
});

test('members bulk delete secrets only within the selected environment', function () {
    [$member, $organisation, $project, $environment] = webSecretScope();
    $secrets = collect([
        app(SecretService::class)->create($environment, 'FIRST_KEY', 'first', $member),
        app(SecretService::class)->create($environment, 'SECOND_KEY', 'second', $member),
        app(SecretService::class)->create($environment, 'KEPT_KEY', 'kept', $member),
    ]);
    $otherEnvironment = Environment::factory()->create(['project_id' => $project->id]);
    $otherSecret = app(SecretService::class)->create($otherEnvironment, 'OTHER_KEY', 'other', $member);
    $route = route('organisations.projects.environments.secrets.destroy-many', [$organisation, $project, $environment]);

    $this->actingAs($member)->delete($route, [
        'ids' => $secrets->take(2)->pluck('id')->all(),
    ])->assertRedirect();

    $secrets->take(2)->each(fn (Secret $secret) => $this->assertModelMissing($secret));
    $this->assertModelExists($secrets->last());
    expect(AuditLog::where('event', 'secret.deleted')->where('metadata->bulk', true)->count())->toBe(2);

    $this->actingAs($member)->delete($route, [
        'ids' => [$secrets->last()->id, $otherSecret->id],
    ])->assertNotFound();

    $this->assertModelExists($secrets->last());
    $this->assertModelExists($otherSecret);
});

test('viewers cannot bulk delete secrets', function () {
    [$viewer, $organisation, $project, $environment] = webSecretScope(ProjectMember::RoleViewer);
    $secret = app(SecretService::class)->create($environment, 'VIEW_ONLY', 'value', $viewer);

    $this->actingAs($viewer)->delete(
        route('organisations.projects.environments.secrets.destroy-many', [$organisation, $project, $environment]),
        ['ids' => [$secret->id]],
    )->assertForbidden();

    $this->assertModelExists($secret);
});
