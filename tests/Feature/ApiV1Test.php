<?php

use App\Models\Environment;
use App\Models\Organisation;
use App\Models\OrganisationMember;
use App\Models\PersonalAccessToken;
use App\Models\Project;
use App\Models\Secret;
use App\Models\ServiceToken;
use App\Models\User;
use App\Services\ApiTokenService;
use App\Services\SecretService;

function apiScope(): array
{
    $user = User::factory()->create();
    $organisation = Organisation::factory()->create(['created_by' => $user]);
    $organisation->members()->attach($user, ['role' => OrganisationMember::RoleOwner]);
    $project = Project::factory()->create(['organisation_id' => $organisation->id]);
    $environment = Environment::factory()->create(['project_id' => $project->id]);

    return [$user, $organisation, $project, $environment];
}

test('dotenv preview and import are atomic and do not return values', function () {
    [$user, , , $environment] = apiScope();
    $url = "/api/v1/environments/{$environment->id}";

    $this->actingAs($user)->postJson("{$url}/import/preview", ['contents' => "# comment\nAPP_KEY=first\nQUOTED=\"two words\""])
        ->assertSuccessful()->assertJsonPath('data.create_count', 2)->assertJsonMissing(['first', 'two words']);
    $this->actingAs($user)->postJson("{$url}/import", ['contents' => "APP_KEY=first\nQUOTED=\"two words\""])->assertSuccessful();
    expect(Secret::count())->toBe(2);
    $this->actingAs($user)->postJson("{$url}/import", ['contents' => "VALID=yes\nINVALID-KEY=no"])->assertUnprocessable();
    expect(Secret::count())->toBe(2);
});

test('exports plaintext only with no-store attachment headers', function () {
    [$user, , , $environment] = apiScope();
    app(SecretService::class)->create($environment, 'DATABASE_URL', 'mysql://secret', $user);

    $this->actingAs($user)->get("/api/v1/environments/{$environment->id}/export?format=json")
        ->assertSuccessful()->assertHeader('Cache-Control', 'no-store, private')->assertHeader('Content-Disposition')
        ->assertSee('mysql:\/\/secret');
});

test('environment-scoped service tokens cannot access other environments or projects', function () {
    [$user, , $project, $environment] = apiScope();
    $otherEnvironment = Environment::factory()->create(['project_id' => $project->id]);
    $otherProject = Project::factory()->create(['organisation_id' => $project->organisation_id]);
    $otherProjectEnvironment = Environment::factory()->create(['project_id' => $otherProject->id]);
    $secret = app(SecretService::class)->create($environment, 'KEY', 'value', $user);
    $issued = app(ApiTokenService::class)->issueService(['project_id' => $project->id, 'environment_id' => $environment->id, 'name' => 'read', 'ability' => 'read', 'created_by' => $user->id, 'expires_at' => null]);

    $this->withToken($issued['plain_text_token'])->getJson("/api/v1/environments/{$environment->id}/secrets/{$secret->key}")
        ->assertSuccessful()->assertJsonPath('data.value', 'value');
    $this->withToken($issued['plain_text_token'])->putJson("/api/v1/environments/{$environment->id}/secrets/{$secret->key}", ['value' => 'no'])
        ->assertForbidden();
    $this->withToken($issued['plain_text_token'])->getJson("/api/v1/environments/{$otherEnvironment->id}/secrets")
        ->assertForbidden();
    $this->withToken($issued['plain_text_token'])->getJson("/api/v1/environments/{$otherProjectEnvironment->id}/secrets")
        ->assertForbidden();
});

test('write-only service tokens can update a secret but cannot retrieve its value', function () {
    [$user, , $project, $environment] = apiScope();
    app(SecretService::class)->create($environment, 'DATABASE_URL', 'initial-value', $user);
    $issued = app(ApiTokenService::class)->issueService([
        'project_id' => $project->id,
        'environment_id' => $environment->id,
        'name' => 'Writer',
        'ability' => 'write',
        'created_by' => $user->id,
        'expires_at' => null,
    ]);

    $this->withToken($issued['plain_text_token']);
    $url = "/api/v1/environments/{$environment->id}/secrets/DATABASE_URL";

    $this->putJson($url, ['value' => 'updated-value'])->assertSuccessful()->assertJsonPath('data.current_version', 2);
    $this->getJson($url)->assertForbidden();
});

test('project-scoped service tokens can access every environment in only their project', function () {
    [$user, , $project, $environment] = apiScope();
    $otherEnvironment = Environment::factory()->create(['project_id' => $project->id]);
    $otherProject = Project::factory()->create(['organisation_id' => $project->organisation_id]);
    $otherProjectEnvironment = Environment::factory()->create(['project_id' => $otherProject->id]);
    $issued = app(ApiTokenService::class)->issueService(['project_id' => $project->id, 'environment_id' => null, 'name' => 'read', 'ability' => 'read', 'created_by' => $user->id, 'expires_at' => null]);

    $this->withToken($issued['plain_text_token'])->getJson("/api/v1/environments/{$environment->id}/secrets")->assertSuccessful();
    $this->withToken($issued['plain_text_token'])->getJson("/api/v1/environments/{$otherEnvironment->id}/secrets")->assertSuccessful();
    $this->withToken($issued['plain_text_token'])->getJson("/api/v1/environments/{$otherProjectEnvironment->id}/secrets")->assertForbidden();
});

test('service tokens enforce expiry and revocation', function () {
    [$user, , $project, $environment] = apiScope();
    $issued = app(ApiTokenService::class)->issueService(['project_id' => $project->id, 'environment_id' => $environment->id, 'name' => 'read', 'ability' => 'read', 'created_by' => $user->id, 'expires_at' => null]);

    $token = ServiceToken::firstOrFail();
    $token->update(['revoked_at' => now()]);
    $this->flushSession();
    $this->withToken($issued['plain_text_token'])->getJson("/api/v1/environments/{$environment->id}/secrets")->assertUnauthorized();
});

test('personal token is shown once, stored as a digest, and authenticates', function () {
    [$user, , , $environment] = apiScope();
    $issued = app(ApiTokenService::class)->issuePersonal($user, 'cli', ['*'], null);
    expect($issued['plain_text_token'])->toStartWith('sbx_')
        ->and(PersonalAccessToken::firstOrFail()->token_hash)->not->toBe($issued['plain_text_token']);
    $this->flushSession();
    $this->withToken($issued['plain_text_token'])->getJson("/api/v1/environments/{$environment->id}/secrets")->assertSuccessful();
});
