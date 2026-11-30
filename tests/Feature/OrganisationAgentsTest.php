<?php

use App\Models\AgentCredential;
use App\Models\AgentToken;
use App\Models\AuditLog;
use App\Models\Environment;
use App\Models\Organisation;
use App\Models\OrganisationMember;
use App\Models\Project;
use App\Models\User;
use App\Services\AgentGateway\Credentials;
use App\Services\AgentGateway\CurlTransfer;
use App\Services\AgentGateway\CurlTransport;
use App\Services\AgentGateway\Destination;
use App\Services\SecretService;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->member = User::factory()->create();
    $this->organisation = Organisation::factory()->create();
    $this->organisation->members()->attach($this->owner, ['role' => OrganisationMember::RoleOwner]);
    $this->organisation->members()->attach($this->member, ['role' => OrganisationMember::RoleMember]);
    $this->base = route('organisations.agents.index', ['organisation' => $this->organisation], absolute: false);
});

test('members can see their organisation’s agent area while owners manage it', function () {
    $this->organisation->agents()->create(['name' => 'Support']);
    foreach (['', '/services', '/credentials', '/logs'] as $section) {
        $this->actingAs($this->member)->get($this->base.$section)->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('organizations/Agents')
                ->where('organization.id', $this->organisation->id)
                ->where('canManage', false));
    }

    $this->post($this->base, ['name' => 'Denied'])->assertForbidden();
    $this->actingAs(User::factory()->create())->get($this->base)->assertForbidden();
    $this->actingAs($this->owner)->post($this->base, ['name' => 'New agent'])->assertRedirect();

    expect($this->organisation->agents()->where('name', 'New agent')->exists())->toBeTrue()
        ->and(AuditLog::query()->where('event', 'agent.created')->exists())->toBeTrue();
});

test('the organisation keeps its agents, credentials and tokens after the creator leaves', function () {
    $this->actingAs($this->owner)->post($this->base, ['name' => 'Durable agent'])->assertRedirect();
    $agent = $this->organisation->agents()->sole();
    $this->post($this->base.'/credentials', ['name' => 'Key', 'source' => 'dedicated', 'password' => 'upstream-durable'])->assertRedirect();
    $credential = $this->organisation->agentCredentials()->sole();
    $token = $this->postJson($this->base.'/'.$agent->id.'/tokens', ['name' => 'Runtime', 'days' => 30])
        ->assertCreated()->assertHeader('Cache-Control', 'no-store, private')->json('token');

    $this->organisation->members()->updateExistingPivot($this->member, ['role' => OrganisationMember::RoleOwner]);
    $this->organisation->members()->detach($this->owner);
    $this->owner->delete();

    $this->actingAs($this->member)->get($this->base)
        ->assertInertia(fn (Assert $page) => $page->has('agents', 1)->where('agents.0.tokens.0.name', 'Runtime')->missing('agents.0.tokens.0.token_hash'))
        ->assertDontSee($token);
    expect($agent->tokens()->sole()->token_hash)->toBe(hash('sha256', $token))
        ->and(app(Credentials::class)->resolve($credential->fresh()))->toBe('upstream-durable');
});

test('stores dedicated credentials write-only and validates them without flashing the value', function () {
    $this->actingAs($this->owner)->from($this->base.'/credentials')
        ->post($this->base.'/credentials', ['name' => 'Invalid', 'source' => 'dedicated', 'password' => "do-not-flash\n"])
        ->assertSessionHasErrors('password')->assertSessionMissing('_old_input.password');
    $this->post($this->base.'/credentials', ['name' => 'Provider key', 'source' => 'dedicated', 'password' => 'first-key'])->assertRedirect();
    $credential = $this->organisation->agentCredentials()->sole();
    expect($credential->ciphertext)->not->toBe('first-key')
        ->and(app(Credentials::class)->resolve($credential))->toBe('first-key');

    $this->patch($this->base.'/credentials/'.$credential->id, ['name' => 'Provider key', 'source' => 'dedicated', 'password' => 'second-key'])->assertRedirect();
    expect(app(Credentials::class)->resolve($credential->fresh()))->toBe('second-key');
    $this->actingAs($this->member)->get($this->base.'/credentials')
        ->assertInertia(fn (Assert $page) => $page->where('credentials.0.available', true)->missing('credentials.0.source')->missing('credentials.0.ciphertext'))
        ->assertDontSee('first-key')->assertDontSee('second-key');
});

test('links an existing secret from the organisation and excludes project details from members', function () {
    $project = Project::factory()->create(['organisation_id' => $this->organisation->id]);
    $environment = Environment::factory()->create(['project_id' => $project->id]);
    $secret = app(SecretService::class)->create($environment, 'PRIVATE_PROVIDER', 'project-secret', $this->owner);
    $otherProject = Project::factory()->create();
    $otherEnvironment = Environment::factory()->create(['project_id' => $otherProject->id]);
    $otherSecret = app(SecretService::class)->create($otherEnvironment, 'OTHER_PROVIDER', 'other-secret', $this->owner);

    $this->actingAs($this->owner)->post($this->base.'/credentials', ['name' => 'Linked', 'source' => 'project', 'secret_id' => $otherSecret->id])
        ->assertSessionHasErrors('secret_id');
    $this->post($this->base.'/credentials', ['name' => 'Linked', 'source' => 'project', 'secret_id' => $secret->id])->assertRedirect();
    $this->get($this->base.'/credentials')->assertInertia(fn (Assert $page) => $page
        ->where('credentials.0.secret_id', $secret->id)->has('projectSecrets', 1))->assertDontSee('project-secret');
    $this->actingAs($this->member)->get($this->base.'/credentials')->assertInertia(fn (Assert $page) => $page
        ->missing('credentials.0.secret_id')->has('projectSecrets', 0))->assertDontSee('PRIVATE_PROVIDER');
});

test('clears grants when service access expands and disallows cross-organisation bindings', function () {
    $agent = $this->organisation->agents()->create(['name' => 'Support']);
    $credential = AgentCredential::factory()->create(['organisation_id' => $this->organisation->id, 'name' => 'Linked', 'source' => 'project']);
    $other = Organisation::factory()->create();
    $otherAgent = $other->agents()->create(['name' => 'Other']);
    $otherCredential = $other->agentCredentials()->create(['name' => 'Other', 'source' => 'project']);
    $attributes = [
        'name' => 'Provider', 'slug' => 'provider', 'origin' => 'https://api.example.com:443/',
        'auth_type' => 'bearer', 'rules' => 'GET /v1/models/*', 'agent_credential_id' => $credential->id,
    ];

    $this->actingAs($this->owner)->post($this->base.'/services', [...$attributes, 'agent_credential_id' => $otherCredential->id])
        ->assertSessionHasErrors('agent_credential_id');
    $this->post($this->base.'/services', $attributes)->assertRedirect();
    $service = $this->organisation->agentServices()->sole();
    expect($service->origin)->toBe('https://api.example.com');

    $this->put($this->base.'/'.$otherAgent->id.'/grants/'.$service->id, ['allowed' => true])->assertNotFound();
    $this->put($this->base.'/'.$agent->id.'/grants/'.$service->id, ['allowed' => true])->assertRedirect();
    expect($agent->services()->count())->toBe(1);

    unset($attributes['slug']);
    $this->patch($this->base.'/services/'.$service->id, [...$attributes, 'name' => 'Renamed', 'rules' => 'GET /v1/models/specific'])->assertRedirect();
    expect($agent->services()->count())->toBe(1);
    $this->patch($this->base.'/services/'.$service->id, [...$attributes, 'rules' => "GET /v1/models\nPOST /v1/messages"])->assertRedirect();
    expect($agent->services()->count())->toBe(0)
        ->and(AuditLog::query()->latest('id')->first()->metadata['grants_cleared'])->toBeTrue();
});

test('normalizes upstream base URLs and clears grants when the base path changes', function () {
    $credential = AgentCredential::factory()->create(['organisation_id' => $this->organisation->id]);
    $payload = [
        ...agentProbePayload($credential),
        'name' => 'Provider',
        'slug' => 'provider',
        'origin' => 'https://API.EXAMPLE.COM:443/api/v1/',
    ];

    $this->actingAs($this->owner)->post($this->base.'/services', $payload)->assertSessionHasNoErrors()->assertRedirect();
    $service = $this->organisation->agentServices()->sole();
    expect($service->origin)->toBe('https://api.example.com/api/v1');
    $agent = $this->organisation->agents()->create(['name' => 'Demo']);
    $agent->services()->attach($service);
    unset($payload['slug']);

    $this->patch($this->base.'/services/'.$service->id, $payload)->assertSessionHasNoErrors()->assertRedirect();
    expect($agent->services()->exists())->toBeTrue();

    $this->patch($this->base.'/services/'.$service->id, [...$payload, 'origin' => 'https://api.example.com/api/v2'])
        ->assertSessionHasNoErrors()->assertRedirect();
    expect($service->fresh()->origin)->toBe('https://api.example.com/api/v2')
        ->and($agent->services()->exists())->toBeFalse();
});

test('rejects unsafe upstream base URLs', function (string $baseUrl) {
    $credential = AgentCredential::factory()->create(['organisation_id' => $this->organisation->id]);
    $this->actingAs($this->owner)->postJson($this->base.'/services/test', [
        ...agentProbePayload($credential),
        'origin' => $baseUrl,
    ])->assertJsonValidationErrors('origin');
})->with([
    'http://api.example.com/api/v1',
    'https://api.example.com:8443/api/v1',
    'https://api.example.com@other.example.com/api/v1',
    'https://api.example.com/api/../v1',
    'https://api.example.com/api/%2e%2e/v1',
    'https://api.example.com//api/v1',
    'https://api.example.com/api/v1?debug=true',
    'https://api.example.com/api/v1#fragment',
]);

test('owners can edit structured rules and errors identify the individual row', function () {
    $credential = AgentCredential::factory()->create(['organisation_id' => $this->organisation->id]);
    $data = [
        'name' => 'Structured service',
        'slug' => 'structured-service',
        'origin' => 'https://api.example.com',
        'auth_type' => 'bearer',
        'agent_credential_id' => $credential->id,
    ];

    $this->actingAs($this->owner)->post($this->base.'/services', [...$data, 'rules' => [
        ['method' => 'GET', 'match' => 'exact', 'path' => '/models'],
        ['method' => 'POST', 'match' => 'prefix', 'path' => '/messages/*'],
    ]])->assertSessionHasErrors('rules.1.path');

    $this->post($this->base.'/services', [...$data, 'rules' => [
        ['method' => 'CONNECT', 'match' => 'exact', 'path' => '/messages'],
    ]])->assertSessionHasErrors('rules.0.method');

    $response = $this->post($this->base.'/services', [...$data, 'rules' => [
        ['method' => 'GET', 'match' => 'exact', 'path' => '/models'],
        ['method' => 'POST', 'match' => 'prefix', 'path' => '/messages'],
    ]]);

    $service = $this->organisation->agentServices()->sole();
    $response->assertRedirect(route('organisations.agents.index', [
        'organisation' => $this->organisation, 'section' => 'services', 'view' => $service->id,
    ]));
    expect($service->rules)->toBe([
        ['method' => 'GET', 'path' => '/models'],
        ['method' => 'POST', 'path' => '/messages/*'],
    ]);

    $agent = $this->organisation->agents()->create(['name' => 'Demo']);
    $agent->services()->attach($service);
    unset($data['slug']);
    $this->patch($this->base.'/services/'.$service->id, [...$data, 'rules' => array_map(
        fn (string $method): array => ['method' => $method, 'match' => 'prefix', 'path' => '/'],
        Destination::Methods,
    )])->assertSessionHasNoErrors()->assertRedirect();

    expect($agent->services()->exists())->toBeFalse()
        ->and($service->fresh()->rules)->toBe(array_map(
            fn (string $method): array => ['method' => $method, 'path' => '/*'],
            Destination::Methods,
        ));
});

test('issues and revokes only the selected agent’s tokens and revokes all when it is disabled', function () {
    $agent = $this->organisation->agents()->create(['name' => 'Worker']);
    $other = $this->organisation->agents()->create(['name' => 'Other worker']);
    $agentUrl = $this->base.'/'.$agent->id;
    $this->actingAs($this->owner)->postJson($agentUrl.'/tokens', ['name' => 'Runtime', 'days' => 30])->assertCreated();
    $token = $agent->tokens()->sole();
    $this->delete($this->base.'/'.$other->id.'/tokens/'.$token->id)->assertNotFound();
    $this->delete($agentUrl.'/tokens/'.$token->id)->assertRedirect();
    expect($token->fresh()->revoked_at)->not->toBeNull();

    $this->postJson($agentUrl.'/tokens', ['name' => 'Second', 'days' => 30])->assertCreated();
    $this->patch($agentUrl, ['disabled' => true])->assertRedirect();
    $this->postJson($agentUrl.'/tokens', ['name' => 'Denied', 'days' => 30])->assertConflict();
    $this->patch($agentUrl, ['disabled' => false])->assertRedirect();
    expect($agent->tokens()->whereNull('revoked_at')->count())->toBe(0)
        ->and(AgentToken::query()->count())->toBe(2);
});

test('members can filter logs from their organisation only', function () {
    $other = Organisation::factory()->create();
    $agent = $this->organisation->agents()->create(['name' => 'Visible agent']);
    $otherAgent = $other->agents()->create(['name' => 'Private agent']);
    $this->organisation->agentRequestLogs()->create(['agent_id' => $agent->id, 'agent_name' => $agent->name, 'method' => 'GET', 'outcome' => 'forbidden']);
    $this->organisation->agentRequestLogs()->create(['agent_id' => $agent->id, 'agent_name' => $agent->name, 'method' => 'GET', 'outcome' => 'success']);
    $other->agentRequestLogs()->create(['agent_id' => $otherAgent->id, 'agent_name' => $otherAgent->name, 'method' => 'GET', 'outcome' => 'success']);

    $this->actingAs($this->member)->get($this->base.'/logs?outcome=success')
        ->assertInertia(fn (Assert $page) => $page->has('logs.entries.data', 1)->has('logs.agents', 1)->where('logs.entries.data.0.agent_name', 'Visible agent'))
        ->assertDontSee('Private agent');
});

function agentProbePayload(AgentCredential $credential): array
{
    return [
        'origin' => 'https://api.example.com',
        'auth_type' => 'header',
        'auth_header' => 'x-api-key',
        'agent_credential_id' => $credential->id,
        'rules' => [['method' => 'GET', 'match' => 'exact', 'path' => '/api/health']],
        'probe_path' => '/api/health',
    ];
}

test('an owner can test an unsaved service draft with its credential and receive only metadata', function () {
    $credential = AgentCredential::factory()->create(['organisation_id' => $this->organisation->id]);
    $value = app(Credentials::class)->resolve($credential);
    $this->mock(Destination::class)->shouldReceive('resolve')->with('api.example.com')->once()->andReturn('8.8.8.8');

    $transfer = Mockery::mock(CurlTransfer::class);
    $transfer->shouldReceive('headers')->once()->andReturn([200, 'application/json']);
    $transfer->shouldReceive('read')->twice()->andReturn('{"upstream_only":"ok"}', null);
    $transfer->shouldReceive('close')->once();
    $this->mock(CurlTransport::class)->shouldReceive('open')->once()->withArgs(
        fn ($url, $host, $address, $method, $headers, $body, $timeout) => $url === 'https://api.example.com/api/v1/health'
            && $host === 'api.example.com'
            && $address === '8.8.8.8'
            && $method === 'GET'
            && in_array('x-api-key: '.$value, $headers, true)
            && $body === ''
            && $timeout === 10
    )->andReturn($transfer);

    $response = $this->actingAs($this->owner)->postJson($this->base.'/services/test', [
        ...agentProbePayload($credential),
        'origin' => 'https://API.EXAMPLE.COM:443/api/v1/',
        'probe_path' => '/health',
        'rules' => [['method' => 'GET', 'match' => 'exact', 'path' => '/health']],
    ])
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonPath('outcome', 'success')
        ->assertJsonPath('status', 200)
        ->assertJsonStructure(['outcome', 'status', 'latency_ms'])
        ->assertDontSee($value)
        ->assertDontSee('upstream_only');

    expect($this->organisation->agentServices()->exists())->toBeFalse()
        ->and(AuditLog::query()->where('event', 'agent.service_tested')->sole()->metadata)->toBe($response->json());
});

test('a connection test enforces ownership, tenant scope, the HTTPS destination and the GET allowlist', function () {
    $credential = AgentCredential::factory()->create(['organisation_id' => $this->organisation->id]);
    $foreign = AgentCredential::factory()->create();
    $payload = agentProbePayload($credential);
    $this->mock(CurlTransport::class)->shouldNotReceive('open');

    $this->actingAs($this->member)->postJson($this->base.'/services/test', $payload)->assertForbidden();
    $this->actingAs($this->owner)->postJson($this->base.'/services/test', [...$payload, 'agent_credential_id' => $foreign->id])->assertJsonValidationErrors('agent_credential_id');
    $this->postJson($this->base.'/services/test', [...$payload, 'probe_path' => 'https://other.example.com'])->assertJsonValidationErrors('probe_path');
    $this->postJson($this->base.'/services/test', [...$payload, 'origin' => 'https://127.0.0.1'])->assertJsonValidationErrors('origin');
    $this->postJson($this->base.'/services/test', [...$payload, 'rules' => [['method' => 'POST', 'match' => 'exact', 'path' => '/api/health']]])
        ->assertOk()->assertJsonPath('outcome', 'path_not_allowed')->assertJsonPath('status', null);

    $this->mock(Destination::class)->shouldReceive('resolve')->with('api.example.com')->once()->andReturn('127.0.0.1');
    $this->postJson($this->base.'/services/test', $payload)->assertOk()->assertJsonPath('outcome', 'destination_unavailable');
});

test('connection test explains the upstream status without relaying the response', function (int $status, string $mediaType, string $outcome) {
    $credential = AgentCredential::factory()->create(['organisation_id' => $this->organisation->id]);
    $this->mock(Destination::class)->shouldReceive('resolve')->once()->andReturn('8.8.8.8');
    $transfer = Mockery::mock(CurlTransfer::class);
    $transfer->shouldReceive('headers')->once()->andReturn([$status, $mediaType]);
    $transfer->shouldNotReceive('read');
    $transfer->shouldReceive('close')->once();
    $this->mock(CurlTransport::class)->shouldReceive('open')->once()->andReturn($transfer);

    $this->actingAs($this->owner)->postJson($this->base.'/services/test', agentProbePayload($credential))
        ->assertOk()->assertJsonPath('outcome', $outcome)->assertJsonPath('status', $status);
})->with([
    [401, 'application/json', 'upstream_denied'],
    [404, 'application/json', 'upstream_not_found'],
    [302, 'text/html', 'upstream_redirect'],
    [200, 'text/plain', 'unsupported_content'],
    [204, '', 'success'],
]);
