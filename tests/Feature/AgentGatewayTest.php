<?php

use App\Models\Agent;
use App\Models\AgentRequestLog;
use App\Models\AgentToken;
use App\Models\Environment;
use App\Models\Organisation;
use App\Models\Project;
use App\Services\AgentGateway\Credentials;
use App\Services\AgentGateway\CurlTransfer;
use App\Services\AgentGateway\CurlTransport;
use App\Services\AgentGateway\Destination;
use App\Services\AgentGateway\GatewayFailure;
use App\Services\SecretService;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    $this->organisation = Organisation::factory()->create();
    $this->agent = Agent::factory()->for($this->organisation)->create(['name' => 'Research agent']);
    $this->gatewayToken = AgentToken::Prefix.str_repeat('A', 64);
    $this->token = $this->agent->tokens()->create([
        'name' => 'Runtime',
        'token_prefix' => substr($this->gatewayToken, 0, 16),
        'token_hash' => hash('sha256', $this->gatewayToken),
        'expires_at' => now()->addDay(),
    ]);
    $this->credential = $this->organisation->agentCredentials()->make(['name' => 'Provider key', 'source' => 'dedicated']);
    app(Credentials::class)->store($this->credential, 'upstream-secret');
    $this->credential->save();
    $this->service = $this->organisation->agentServices()->create([
        'name' => 'Provider', 'slug' => 'provider', 'origin' => 'https://api.example.com',
        'auth_type' => 'header', 'auth_header' => 'x-api-key', 'agent_credential_id' => $this->credential->id,
        'request_headers' => ['anthropic-version', 'x-api-key', 'authorization', 'host', 'cookie'],
        'rules' => [
            ['method' => 'POST', 'path' => '/v1/messages'],
            ['method' => 'GET', 'path' => '/v1/models/*'],
        ],
    ]);
    $this->agent->services()->attach($this->service);
    $this->url = route('agent-gateway', [$this->organisation->id, $this->service->slug], absolute: false);
    $this->mock(Destination::class)->shouldReceive('resolve')->with('api.example.com')->andReturn('8.8.8.8')->byDefault();
});

function agentUpstream(int $status, string $type, array $chunks = []): CurlTransfer
{
    $transfer = Mockery::mock(CurlTransfer::class);
    $transfer->shouldReceive('headers')->once()->andReturn([$status, $type]);
    if ($chunks !== []) {
        $transfer->shouldReceive('read')->andReturn(...$chunks);
    }
    $transfer->shouldReceive('close')->once();

    return $transfer;
}

test('injects only the configured credential and captures metadata for a bounded JSON call', function () {
    $transfer = agentUpstream(200, 'application/json', ['{"object":"message"}', null]);
    $this->mock(CurlTransport::class)->shouldReceive('open')->once()->withArgs(function ($url, $host, $address, $method, $headers, $body) {
        expect(AgentRequestLog::query()->sole()->outcome)->toBe('pending');
        expect($url)->toBe('https://api.example.com/v1/messages?limit=1&filter=private-query')
            ->and($host)->toBe('api.example.com')
            ->and($address)->toBe('8.8.8.8')
            ->and($method)->toBe('POST')
            ->and($headers)->toContain('x-api-key: upstream-secret', 'anthropic-version: 2023-06-01', 'content-type: application/json')
            ->and(implode(' ', $headers))->not->toContain($this->gatewayToken, 'session=private-cookie', 'private-header')
            ->and($body)->toBe('{"input":"private-body"}');

        return true;
    })->andReturn($transfer);

    $response = $this->postJson($this->url.'/v1/messages?limit=1&filter=private-query', ['input' => 'private-body'], [
        'X-API-Key' => $this->gatewayToken,
        'anthropic-version' => '2023-06-01',
        'Cookie' => 'session=private-cookie',
        'x-other' => 'private-header',
    ])->assertOk()->assertExactJson(['object' => 'message']);

    $log = AgentRequestLog::query()->sole();
    expect($log->id)->toBe($response->headers->get('X-Request-Id'))
        ->and($log->agent_service_id)->toBe($this->service->id)
        ->and($log->matched_rule)->toBe('/v1/messages')
        ->and($log->outcome)->toBe('success')
        ->and($log->status)->toBe(200)
        ->and($log->toJson())->not->toContain('private-', 'upstream-secret', $this->gatewayToken);
});

test('prefixes gateway paths and queries while matching rules relative to the base URL', function () {
    $this->service->update([
        'origin' => 'https://api.example.com/api/v1',
        'rules' => [['method' => 'GET', 'path' => '/servers']],
    ]);
    $this->mock(CurlTransport::class)->shouldReceive('open')->once()->withArgs(
        fn ($url, $host, $address, $method) => $url === 'https://api.example.com/api/v1/servers?limit=1'
            && $host === 'api.example.com' && $address === '8.8.8.8' && $method === 'GET',
    )->andReturn(agentUpstream(200, 'application/json', ['{"servers":[]}', null]));

    $this->withToken($this->gatewayToken)->get($this->url.'/servers?limit=1')->assertOk();
    $this->get($this->url.'/api/v1/servers')->assertForbidden();
    expect(AgentRequestLog::query()->where('outcome', 'success')->sole()->matched_rule)->toBe('/servers');
});

test('rejects ambiguous authentication, expired and revoked credentials, and tokens from another organisation', function () {
    $this->mock(CurlTransport::class)->shouldNotReceive('open');
    $path = '/v1/models/model-a';

    $this->withToken($this->gatewayToken)->get($this->url.$path, ['X-API-Key' => $this->gatewayToken])->assertUnauthorized();
    $another = Organisation::factory()->create();
    $this->withToken($this->gatewayToken)->getJson(route('agent-gateway-request', [$another->id, 'provider', 'v1/models/model-a'], absolute: false))->assertUnauthorized();

    $this->token->update(['expires_at' => now()->subSecond()]);
    $this->get($this->url.$path)->assertUnauthorized();
    $this->token->update(['expires_at' => now()->addDay(), 'revoked_at' => now()]);
    $this->get($this->url.$path)->assertUnauthorized();
    $this->getJson('/api/v1/organisations')->assertUnauthorized();
});

test('checks grants, methods and canonical paths before opening an upstream connection', function () {
    $this->mock(CurlTransport::class)->shouldNotReceive('open');
    $this->withToken($this->gatewayToken)->get($this->url.'/v1/messages')->assertForbidden();
    $this->get($this->url.'/v1/models-extra/demo')->assertForbidden();
    $this->get($this->url.'/v1/models/%2e%2e/messages')->assertBadRequest();
    $this->get($this->url.'/v1/models/../messages')->assertBadRequest();
    $this->get($this->url.'/v1/models//messages')->assertBadRequest();
    $this->get($this->url.'/v1/models/demo%252Fmessages')->assertBadRequest();
    $this->agent->services()->detach();
    $this->get($this->url.'/v1/models/demo')->assertForbidden();

    expect(AgentRequestLog::query()->where('outcome', 'forbidden')->count())->toBe(3)
        ->and(AgentRequestLog::query()->where('outcome', 'invalid_path')->count())->toBe(4);
});

test('unrestricted requests still require service access and stay on the configured origin', function () {
    $this->service->update(['rules' => array_map(
        fn (string $method): array => ['method' => $method, 'path' => '/*'],
        Destination::Methods,
    )]);

    $transport = $this->mock(CurlTransport::class);
    $transport->shouldReceive('open')->once()
        ->withArgs(fn (string $url, string $host, string $address, string $method): bool => $url === 'https://api.example.com/arbitrary/nested/path' && $method === 'DELETE')
        ->andReturn(agentUpstream(204, ''));

    $this->withToken($this->gatewayToken)->delete($this->url.'/arbitrary/nested/path')->assertNoContent();
    $this->agent->services()->detach($this->service);
    $this->delete($this->url.'/arbitrary/nested/path')->assertForbidden();
});

test('rejects private and special addresses even when returned by the resolver', function (string $address) {
    $this->mock(Destination::class)->shouldReceive('resolve')->andReturn($address);
    $this->mock(CurlTransport::class)->shouldNotReceive('open');

    $this->withToken($this->gatewayToken)->get($this->url.'/v1/models/demo')
        ->assertStatus(502)->assertJsonPath('error.code', 'destination_unavailable');
})->with(['127.0.0.1', '169.254.169.254', '10.10.0.1', '100.64.0.1', '224.0.0.1', '::1', '::ffff:127.0.0.1', '64:ff9b::a9fe:a9fe', '2002:7f00:1::']);

test('rejects a non-JSON or oversized request before opening a connection', function () {
    $this->mock(CurlTransport::class)->shouldNotReceive('open');
    $this->withToken($this->gatewayToken)->call('POST', $this->url.'/v1/messages', server: ['CONTENT_TYPE' => 'text/plain', 'HTTP_AUTHORIZATION' => 'Bearer '.$this->gatewayToken], content: 'plaintext')
        ->assertBadRequest();
    $this->postJson($this->url.'/v1/messages', ['input' => str_repeat('a', 2 * 1024 * 1024)])
        ->assertStatus(413);
});

test('blocks redirects and removes upstream error descriptions', function (int $upstream, int $expected, string $outcome) {
    $this->mock(CurlTransport::class)->shouldReceive('open')->once()->andReturn(agentUpstream($upstream, 'application/json'));
    $this->withToken($this->gatewayToken)->get($this->url.'/v1/models/demo')
        ->assertStatus($expected)->assertJsonPath('error.code', $outcome)->assertHeaderMissing('Location');
})->with([[302, 502, 'invalid_upstream_response'], [401, 401, 'upstream_error']]);

test('suppresses a credential echoed in JSON including an escaped echo', function (string $body) {
    $this->mock(CurlTransport::class)->shouldReceive('open')->once()->andReturn(agentUpstream(200, 'application/json', [$body, null]));
    $this->withToken($this->gatewayToken)->get($this->url.'/v1/models/demo')->assertStatus(502)
        ->assertJsonPath('error.code', 'credential_echo_blocked')->assertDontSee('upstream-secret');
})->with(['{"reflected":"upstream-secret"}', '{"reflected":"upstream-\u0073ecret"}']);

test('relays complete SSE events and drops a reflected event without releasing a partial event', function () {
    $transfer = agentUpstream(200, 'text/event-stream', [
        "event: message\r\ndata: {\"text\":\"safe\"}\r\n\r",
        "\ndata: {\"text\":\"upstream-",
        "secret\"}\n\n",
        null,
    ]);
    $this->mock(CurlTransport::class)->shouldReceive('open')->once()->andReturn($transfer);

    $response = $this->withToken($this->gatewayToken)->postJson($this->url.'/v1/messages', ['stream' => true])
        ->assertOk()->assertHeader('Content-Type', 'text/event-stream; charset=utf-8')->assertHeader('X-Accel-Buffering', 'no');

    expect($response->streamedContent())->toBe("event: message\r\ndata: {\"text\":\"safe\"}\r\n\r\n")
        ->and(AgentRequestLog::query()->sole()->outcome)->toBe('credential_echo_blocked');
});

test('logs interrupted streams and releases capacity', function (string $outcome, int $status) {
    $transfer = agentUpstream(200, 'text/event-stream');
    $transfer->shouldReceive('read')->once()->andThrow(new GatewayFailure($outcome, $status));
    $this->mock(CurlTransport::class)->shouldReceive('open')->once()->andReturn($transfer);

    $response = $this->withToken($this->gatewayToken)->postJson($this->url.'/v1/messages', ['stream' => true])->assertOk();
    expect($response->streamedContent())->toBe('')
        ->and(AgentRequestLog::query()->sole()->outcome)->toBe($outcome)
        ->and(Cache::lock('agent-gateway:'.$this->agent->id.':1', 2)->get())->toBeTrue();
})->with([['upstream_timeout', 504], ['client_disconnected', 499]]);

test('limits concurrent requests per agent without calling upstream', function () {
    $this->mock(CurlTransport::class)->shouldNotReceive('open');
    foreach ([1, 2] as $slot) {
        expect(Cache::lock('agent-gateway:'.$this->agent->id.':'.$slot, 20)->get())->toBeTrue();
    }

    $this->withToken($this->gatewayToken)->get($this->url.'/v1/models/demo')->assertTooManyRequests()
        ->assertJsonPath('error.code', 'concurrency_limited');
});

test('uses the current version of a linked secret and fails after deletion', function () {
    $project = Project::factory()->create(['organisation_id' => $this->organisation->id]);
    $environment = Environment::factory()->create(['project_id' => $project->id]);
    $secrets = app(SecretService::class);
    $secret = $secrets->create($environment, 'PROVIDER_KEY', 'linked-v1', null);

    $this->credential->update(['source' => 'project', 'secret_id' => $secret->id, 'ciphertext' => null]);
    $this->service->update(['auth_type' => 'bearer', 'auth_header' => null]);

    $transport = $this->mock(CurlTransport::class);
    foreach (['linked-v1', 'linked-v2'] as $expected) {
        $transport->shouldReceive('open')->once()->ordered()
            ->withArgs(fn ($url, $host, $address, $method, $headers) => in_array('authorization: Bearer '.$expected, $headers, true))
            ->andReturn(agentUpstream(200, 'application/json', ['{"ok":true}', null]));
    }

    $this->withToken($this->gatewayToken)->get($this->url.'/v1/models/demo')->assertOk();
    $secret = $secrets->update($secret, 'linked-v2', null);
    $this->get($this->url.'/v1/models/demo')->assertOk();
    $secret->delete();
    $this->get($this->url.'/v1/models/demo')->assertServiceUnavailable()
        ->assertJsonPath('error.code', 'credential_unavailable');
});

test('rejects credentials belonging to another organisation even if linked in storage', function () {
    $other = Organisation::factory()->create();
    $credential = $other->agentCredentials()->create(['name' => 'Other', 'source' => 'project']);
    $this->service->update(['agent_credential_id' => $credential->id]);
    $this->mock(CurlTransport::class)->shouldNotReceive('open');

    $this->withToken($this->gatewayToken)->get($this->url.'/v1/models/demo')->assertServiceUnavailable();
});
