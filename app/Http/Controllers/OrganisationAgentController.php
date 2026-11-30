<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveAgentCredentialRequest;
use App\Http\Requests\SaveAgentServiceRequest;
use App\Http\Requests\TestAgentServiceRequest;
use App\Models\Agent;
use App\Models\AgentCredential;
use App\Models\AgentService;
use App\Models\AgentToken;
use App\Models\Organisation;
use App\Models\Secret;
use App\Services\AgentGateway\Credentials;
use App\Services\AgentGateway\Destination;
use App\Services\AgentGateway\GatewayFailure;
use App\Services\AgentGateway\ResponseContent;
use App\Services\AgentGateway\Upstream;
use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\HeaderBag;
use Throwable;

class OrganisationAgentController extends Controller
{
    public function __construct(private AuditLogService $audit, private Credentials $credentials) {}

    public function index(Request $request, Organisation $organisation, string $section = 'agents'): Response
    {
        Gate::authorize('view', $organisation);
        $canManage = $request->user()->can('update', $organisation);

        return Inertia::render('organizations/Agents', [
            'organization' => $organisation->only('id', 'name', 'slug'),
            'section' => $section,
            'canManage' => $canManage,
            'agents' => $section === 'agents' ? $organisation->agents()->with(['services:id,name', ...($canManage ? ['tokens:id,agent_id,name,token_prefix,expires_at,revoked_at'] : [])])->orderBy('name')->get() : [],
            'services' => in_array($section, ['agents', 'services'], true) ? $organisation->agentServices()->with($section === 'services' ? ['agents:id,name'] : [])->orderBy('name')->get()
                ->map(fn (AgentService $service): array => [
                    ...$service->toArray(),
                    'gateway_url' => route('agent-gateway', [$organisation->id, $service->slug]),
                ]) : [],
            'credentials' => in_array($section, ['credentials', 'services'], true)
                ? $organisation->agentCredentials()->with($canManage && $section === 'credentials' ? ['secret.environment.project'] : [])->orderBy('name')->get()
                    ->map(fn (AgentCredential $credential): array => [
                        ...$credential->only('id', 'name'),
                        'available' => $credential->available(),
                        ...($canManage ? [
                            'source' => $credential->source,
                            'secret_id' => $section === 'credentials' && $credential->secret && $request->user()->can('reveal', $credential->secret) ? $credential->secret_id : null,
                        ] : []),
                    ]) : [],
            'projectSecrets' => $section === 'credentials' && $canManage ? $this->projectSecrets($request, $organisation) : [],
            'logs' => $section === 'logs' ? $this->logs($request, $organisation) : null,
            'logFilters' => $section === 'logs' ? $request->only('agent', 'service', 'outcome') : [],
        ]);
    }

    public function storeAgent(Request $request, Organisation $organisation): RedirectResponse
    {
        Gate::authorize('update', $organisation);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('agents')->where('organisation_id', $organisation->id)],
        ]);

        $agent = $organisation->agents()->create($data);
        $this->record('agent.created', $request, $organisation, $agent);

        return to_route('organisations.agents.index', ['organisation' => $organisation, 'view' => $agent->id]);
    }

    public function updateAgent(Request $request, Organisation $organisation, Agent $agent): RedirectResponse
    {
        Gate::authorize('update', $organisation);
        $data = $request->validate(['disabled' => ['required', 'boolean']]);

        DB::transaction(function () use ($agent, $data, $organisation, $request): void {
            $agent = $organisation->agents()->lockForUpdate()->findOrFail($agent->id);
            $agent->update(['disabled_at' => $data['disabled'] ? now() : null]);
            if ($data['disabled']) {
                $agent->tokens()->whereNull('revoked_at')->update(['revoked_at' => now()]);
            }
            $this->record($data['disabled'] ? 'agent.disabled' : 'agent.enabled', $request, $organisation, $agent);
        });

        return back();
    }

    public function updateGrant(Request $request, Organisation $organisation, Agent $agent, AgentService $agentService): RedirectResponse
    {
        Gate::authorize('update', $organisation);
        $data = $request->validate(['allowed' => ['required', 'boolean']]);

        DB::transaction(function () use ($agent, $agentService, $data, $organisation, $request): void {
            $agent = $organisation->agents()->findOrFail($agent->id);
            $service = $organisation->agentServices()->lockForUpdate()->findOrFail($agentService->id);
            $changes = $data['allowed'] ? $service->agents()->syncWithoutDetaching([$agent->id])['attached'] : $service->agents()->detach($agent->id);
            if ($changes) {
                $this->record($data['allowed'] ? 'agent.service_granted' : 'agent.service_revoked', $request, $organisation, $agent, ['service_id' => $service->id]);
            }
        });

        return back();
    }

    public function storeToken(Request $request, Organisation $organisation, Agent $agent): JsonResponse
    {
        Gate::authorize('update', $organisation);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'days' => ['required', 'integer', 'min:1', 'max:90'],
        ]);

        return DB::transaction(function () use ($agent, $data, $organisation, $request): JsonResponse {
            $agent = $organisation->agents()->lockForUpdate()->findOrFail($agent->id);
            abort_if($agent->disabled_at !== null, 409);

            $token = AgentToken::Prefix.Str::random(64);
            $model = $agent->tokens()->create([
                'name' => $data['name'],
                'expires_at' => now()->addDays((int) $data['days']),
                'token_hash' => hash('sha256', $token),
                'token_prefix' => substr($token, 0, 16),
            ]);
            $this->record('agent.token_issued', $request, $organisation, $model, ['agent_id' => $agent->id]);

            return response()->json(['token' => $token], 201, ['Cache-Control' => 'no-store, private']);
        });
    }

    public function revokeToken(Request $request, Organisation $organisation, Agent $agent, AgentToken $token): RedirectResponse
    {
        Gate::authorize('update', $organisation);
        if ($agent->tokens()->whereKey($token)->whereNull('revoked_at')->update(['revoked_at' => now()])) {
            $this->record('agent.token_revoked', $request, $organisation, $token, ['agent_id' => $agent->id]);
        }

        return back();
    }

    public function storeService(SaveAgentServiceRequest $request, Organisation $organisation): RedirectResponse
    {
        $service = $organisation->agentServices()->create($request->attributesForService());
        $this->record('agent.service_created', $request, $organisation, $service);

        return to_route('organisations.agents.index', ['organisation' => $organisation, 'section' => 'services', 'view' => $service->id]);
    }

    public function testService(TestAgentServiceRequest $request, Organisation $organisation, Upstream $upstream, ResponseContent $content): JsonResponse
    {
        $service = new AgentService(Arr::except($request->attributesForService(), ['probe_path']));
        $path = $request->string('probe_path')->toString();
        $started = hrtime(true);
        $transfer = null;
        $status = null;

        try {
            if (Destination::matchedRule($service->rules, 'GET', $path) === null) {
                throw new GatewayFailure('path_not_allowed');
            }

            [$transfer, $credential] = $upstream->open($service, $organisation->id, $path, 'GET', new HeaderBag, timeout: 10);
            [$status, $mediaType] = $transfer->headers();

            $outcome = match (true) {
                in_array($status, [401, 403], true) => 'upstream_denied',
                $status === 404 => 'upstream_not_found',
                $status >= 300 && $status < 400 => 'upstream_redirect',
                $status < 200 || $status >= 300 => 'upstream_error',
                in_array($status, [204, 205], true), $mediaType === 'text/event-stream', ResponseContent::isJson($mediaType) => 'success',
                default => 'unsupported_content',
            };

            if ($outcome === 'success' && ! in_array($status, [204, 205], true) && ResponseContent::isJson($mediaType)) {
                $content->json($transfer, $credential);
            }
        } catch (GatewayFailure $failure) {
            $outcome = $failure->outcome;
        } catch (Throwable $failure) {
            Log::error('Agent service connection test failed.', ['organisation_id' => $organisation->id, 'exception_type' => $failure::class]);
            $outcome = 'gateway_error';
        } finally {
            $transfer?->close();
        }

        $result = ['outcome' => $outcome, 'status' => $status, 'latency_ms' => (int) ((hrtime(true) - $started) / 1_000_000)];
        $this->audit->record('agent.service_tested', $organisation, $request->user(), metadata: $result, request: $request);

        return response()->json($result, headers: ['Cache-Control' => 'no-store, private']);
    }

    public function updateService(SaveAgentServiceRequest $request, Organisation $organisation, AgentService $agentService): RedirectResponse
    {
        DB::transaction(function () use ($request, $organisation, $agentService): void {
            $service = $organisation->agentServices()->lockForUpdate()->findOrFail($agentService->id);
            $originalRules = $service->rules;
            $service->fill($request->attributesForService());

            $clearGrants = $service->isDirty('origin') || Destination::expandsRules($originalRules, $service->rules);
            if ($clearGrants) {
                $service->agents()->detach();
            }
            $service->save();
            $this->record('agent.service_updated', $request, $organisation, $service, ['grants_cleared' => $clearGrants]);
        });

        return back();
    }

    public function destroyService(Request $request, Organisation $organisation, AgentService $agentService): RedirectResponse
    {
        Gate::authorize('update', $organisation);
        $agentService->delete();
        $this->record('agent.service_deleted', $request, $organisation, $agentService);

        return to_route('organisations.agents.index', [$organisation, 'services']);
    }

    public function storeCredential(SaveAgentCredentialRequest $request, Organisation $organisation): RedirectResponse
    {
        $credential = $organisation->agentCredentials()->make();
        $this->saveCredential($request, $credential);
        $this->record('agent.credential_created', $request, $organisation, $credential);

        return to_route('organisations.agents.index', ['organisation' => $organisation, 'section' => 'credentials', 'view' => $credential->id]);
    }

    public function updateCredential(SaveAgentCredentialRequest $request, Organisation $organisation, AgentCredential $agentCredential): RedirectResponse
    {
        $this->saveCredential($request, $agentCredential);
        $this->record('agent.credential_updated', $request, $organisation, $agentCredential);

        return back();
    }

    public function destroyCredential(Request $request, Organisation $organisation, AgentCredential $agentCredential): RedirectResponse
    {
        Gate::authorize('update', $organisation);
        $agentCredential->delete();
        $this->record('agent.credential_deleted', $request, $organisation, $agentCredential);

        return to_route('organisations.agents.index', [$organisation, 'credentials']);
    }

    private function saveCredential(SaveAgentCredentialRequest $request, AgentCredential $credential): void
    {
        $data = $request->safe();
        $credential->fill($data->only(['name', 'source']));
        $credential->secret_id = $data['secret_id'] ?? null;

        if ($credential->source === 'project') {
            $credential->fill(['ciphertext' => null, 'nonce' => null, 'algorithm' => null, 'key_version' => null]);
        } elseif (isset($data['password'])) {
            $this->credentials->store($credential, $data['password']);
        }

        $credential->save();
    }

    /** @return list<array{id: string, label: string}> */
    private function projectSecrets(Request $request, Organisation $organisation): array
    {
        return array_values(Secret::query()->with('environment.project')
            ->whereHas('environment.project', fn ($query) => $query->where('organisation_id', $organisation->id))
            ->orderBy('key')->get()
            ->filter(fn (Secret $secret): bool => $request->user()->can('reveal', $secret))
            ->map(fn (Secret $secret): array => [
                'id' => $secret->id,
                'label' => "{$secret->environment->project->name} / {$secret->environment->name} / {$secret->key}",
            ])->all());
    }

    /** @return array<string, mixed> */
    private function logs(Request $request, Organisation $organisation): array
    {
        $filters = $request->validate([
            'agent' => ['nullable', 'ulid'],
            'service' => ['nullable', 'ulid'],
            'outcome' => ['nullable', 'string', 'max:32', 'regex:/\A[a-z_]+\z/'],
        ]);

        $relation = $organisation->agentRequestLogs();
        $entries = $relation
            ->when($filters['agent'] ?? null, fn ($query, $id) => $query->where('agent_id', $id))
            ->when($filters['service'] ?? null, fn ($query, $id) => $query->where('agent_service_id', $id))
            ->when($filters['outcome'] ?? null, fn ($query, $outcome) => $query->where('outcome', $outcome))
            ->latest('id')->cursorPaginate(30)->withQueryString();

        return [
            'entries' => $entries,
            'agents' => $organisation->agentRequestLogs()->selectRaw('agent_id as id, max(agent_name) as name')->groupBy('agent_id')->orderBy('name')->get(),
            'services' => $organisation->agentRequestLogs()->whereNotNull('agent_service_id')->selectRaw('agent_service_id as id, max(service_name) as name')->groupBy('agent_service_id')->orderBy('name')->get(),
        ];
    }

    /** @param array<string, mixed> $metadata */
    private function record(string $event, Request $request, Organisation $organisation, Model $subject, array $metadata = []): void
    {
        $this->audit->record($event, $organisation, $request->user(), $subject, $metadata, $request);
    }
}
