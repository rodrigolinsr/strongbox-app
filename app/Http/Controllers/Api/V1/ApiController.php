<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Environment;
use App\Models\Organisation;
use App\Models\PersonalAccessToken;
use App\Models\Project;
use App\Models\Secret;
use App\Models\ServiceToken;
use App\Models\User;
use App\Services\ApiTokenService;
use App\Services\AuditLogService;
use App\Services\DotenvService;
use App\Services\SecretService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class ApiController extends Controller
{
    public function organisations(Request $request): Response
    {
        return response()->json(['data' => $request->user()->organisations()->get(['organisations.id', 'name', 'slug'])]);
    }

    public function projects(Request $request, Organisation $organisation): Response
    {
        Gate::authorize('view', $organisation);

        return response()->json(['data' => $organisation->projects()->get()->filter(fn (Project $project) => $project->canView($request->user()))->values()]);
    }

    public function project(Request $request, Project $project): Response
    {
        Gate::authorize('view', $project);

        return response()->json(['data' => $project]);
    }

    public function environments(Request $request, Project $project): Response
    {
        Gate::authorize('view', $project);

        return response()->json(['data' => $project->environments]);
    }

    public function secrets(Request $request, Environment $environment): Response
    {
        $this->view($request, $environment);

        return response()->json(['data' => $environment->secrets()->latest()->get()->map->only('id', 'key', 'current_version', 'created_at', 'updated_at')]);
    }

    public function get(Request $request, Environment $environment, string $key, SecretService $secrets, AuditLogService $audits): Response
    {
        $secret = $this->secret($environment, $key);
        $this->read($request, $secret);
        $audits->record('secret.revealed', $environment->project->organisation, $request->user(), $secret, ['version' => $secret->current_version], $request);

        return response()->json(['data' => ['key' => $secret->key, 'value' => $secrets->reveal($secret)]]);
    }

    public function store(Request $request, Environment $environment, SecretService $secrets, AuditLogService $audits): Response
    {
        $this->write($request, $environment);
        $data = $this->input($request, true);
        $secret = $secrets->create($environment, $data['key'], $data['value'], $this->actor($request), $data['description'] ?? null, $data['change_note'] ?? null);
        $audits->record('secret.created', $environment->project->organisation, $request->user(), $secret, [], $request);

        return response()->json(['data' => $secret->only('id', 'key', 'current_version')], 201);
    }

    public function update(Request $request, Environment $environment, string $key, SecretService $secrets, AuditLogService $audits): Response
    {
        $this->write($request, $environment);
        $data = $this->input($request, false);
        $secret = $secrets->update($this->secret($environment, $key), $data['value'] ?? null, $this->actor($request), $data['description'] ?? null, $data['change_note'] ?? null, array_key_exists('description', $data));
        $audits->record('secret.updated', $environment->project->organisation, $request->user(), $secret, ['version' => $secret->current_version], $request);

        return response()->json(['data' => $secret->only('id', 'key', 'current_version')]);
    }

    public function destroy(Request $request, Environment $environment, string $key, AuditLogService $audits): Response
    {
        $secret = $this->secret($environment, $key);
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        Gate::authorize('delete', $secret);
        $audits->record('secret.deleted', $environment->project->organisation, $user, $secret, [], $request);
        $secret->delete();

        return response()->noContent();
    }

    public function versions(Request $request, Environment $environment, string $key): Response
    {
        $secret = $this->secret($environment, $key);
        $this->read($request, $secret);

        return response()->json(['data' => $secret->versions()->latest('version')->get()->map->only('id', 'version', 'actor_type', 'actor_id', 'change_note', 'created_at')]);
    }

    public function copy(Request $request, Environment $environment, string $key, AuditLogService $audits): Response
    {
        $secret = $this->secret($environment, $key);
        $this->read($request, $secret);
        $audits->record('secret.copied', $environment->project->organisation, $request->user(), $secret, [], $request);

        return response()->json(['data' => ['recorded' => true]]);
    }

    public function preview(Request $request, Environment $environment, DotenvService $dotenv): Response
    {
        $this->write($request, $environment);
        $values = $dotenv->parse($this->contents($request));
        $existing = $environment->secrets()->pluck('id', 'key')->all();

        return response()->json(['data' => ['create_count' => count(array_diff_key($values, $existing)), 'update_count' => count(array_intersect_key($values, $existing)), 'conflict_count' => 0, 'keys' => array_keys($values)]]);
    }

    public function import(Request $request, Environment $environment, DotenvService $dotenv, SecretService $secrets, AuditLogService $audits): Response
    {
        $this->write($request, $environment);
        $values = $dotenv->parse($this->contents($request));
        DB::transaction(function () use ($environment, $values, $secrets, $request) {
            foreach ($values as $key => $value) {
                $secret = $environment->secrets()->where('key', $key)->first();
                $secret ? $secrets->update($secret, $value, $this->actor($request)) : $secrets->create($environment, $key, $value, $this->actor($request));
            }
        });
        $audits->record('secret.imported', $environment->project->organisation, $request->user(), $environment, ['count' => count($values)], $request);

        return response()->json(['data' => ['count' => count($values)]]);
    }

    public function export(Request $request, Environment $environment, DotenvService $dotenv, SecretService $secrets, AuditLogService $audits): Response
    {
        $this->view($request, $environment);
        $format = $request->validate(['format' => ['required', Rule::in(['dotenv', 'json'])]])['format'];
        $values = $environment->secrets()->get()->mapWithKeys(fn (Secret $secret) => [$secret->key => $secrets->reveal($secret)])->all();
        $audits->record('secret.exported', $environment->project->organisation, $request->user(), $environment, ['format' => $format], $request);

        return response($format === 'json' ? json_encode($values, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT)."\n" : $dotenv->dotenv($values), 200, ['Content-Type' => $format === 'json' ? 'application/json' : 'text/plain', 'Content-Disposition' => 'attachment; filename="'.Str::slug($environment->name).'.'.($format === 'json' ? 'json' : 'env').'"']);
    }

    public function createPersonal(Request $request, ApiTokenService $tokens): Response
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'expires_at' => ['nullable', 'date', 'after:now']]);

        return response()->json(['data' => $tokens->issuePersonal($request->user(), $data['name'], ['*'], isset($data['expires_at']) ? new \DateTimeImmutable($data['expires_at']) : null)], 201);
    }

    public function revokePersonal(Request $request, PersonalAccessToken $token): Response
    {
        abort_unless($token->user_id === $request->user()->id, 404);
        $token->update(['revoked_at' => now()]);

        return response()->noContent();
    }

    public function serviceTokens(Request $request, Project $project): Response
    {
        Gate::authorize('update', $project);

        return response()->json(['data' => $project->serviceTokens()->get()]);
    }

    public function createService(Request $request, Project $project, ApiTokenService $tokens, AuditLogService $audits): Response
    {
        Gate::authorize('update', $project);
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'environment_id' => ['nullable', Rule::exists('environments', 'id')->where('project_id', $project->id)], 'ability' => ['required', Rule::in(['read', 'write', 'read-write'])], 'expires_at' => ['nullable', 'date', 'after:now']]);
        $issued = $tokens->issueService([...$data, 'project_id' => $project->id, 'created_by' => $request->user()->id]);
        $audits->record('service_token.created', $project->organisation, $request->user(), $project, ['ability' => $data['ability'], 'environment_id' => $data['environment_id'] ?? null], $request);

        return response()->json(['data' => $issued], 201);
    }

    public function revokeService(Request $request, Project $project, ServiceToken $token, AuditLogService $audits): Response
    {
        Gate::authorize('update', $project);
        abort_unless($token->project_id === $project->id, 404);
        $token->update(['revoked_at' => now()]);
        $audits->record('service_token.revoked', $project->organisation, $request->user(), $token, [], $request);

        return response()->noContent();
    }

    private function secret(Environment $environment, string $key): Secret
    {
        return $environment->secrets()->where('key', $key)->firstOrFail();
    }

    private function actor(Request $request): ?Model
    {
        return $request->user() ?? $request->attributes->get('api_token');
    }

    private function view(Request $request, Environment $environment): void
    {
        if ($request->user()) {
            Gate::authorize('view', $environment);

            return;
        } $this->service($request, $environment, 'read');
    }

    private function read(Request $request, Secret $secret): void
    {
        $this->view($request, $secret->environment);
    }

    private function write(Request $request, Environment $environment): void
    {
        if ($request->user()) {
            Gate::authorize('write', [Secret::class, $environment]);

            return;
        } $this->service($request, $environment, 'write');
    }

    private function service(Request $request, Environment $environment, string $ability): void
    {
        $token = $request->attributes->get('api_token');
        abort_unless($token instanceof ServiceToken, 403);

        abort_unless(
            ($token->ability === $ability || $token->ability === 'read-write')
            && $token->project_id === $environment->project_id
            && ($token->environment_id === null || $token->environment_id === $environment->id),
            403,
        );
    }

    private function contents(Request $request): string
    {
        return $request->validate(['contents' => ['required', 'string', 'max:1048576']])['contents'];
    }

    /**
     * @return array<string, mixed>
     */
    private function input(Request $request, bool $creating): array
    {
        return $request->validate($creating ? ['key' => ['required', 'regex:/^[A-Za-z_][A-Za-z0-9_]*$/', 'max:255'], 'value' => ['required', 'string', 'max:65536'], 'description' => ['nullable', 'string', 'max:65535'], 'change_note' => ['nullable', 'string', 'max:65535']] : ['value' => ['sometimes', 'nullable', 'string', 'max:65536'], 'description' => ['sometimes', 'nullable', 'string', 'max:65535'], 'change_note' => ['nullable', 'string', 'max:65535']]);
    }
}
