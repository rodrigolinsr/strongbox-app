<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSecretRequest;
use App\Http\Requests\UpdateSecretRequest;
use App\Models\Environment;
use App\Models\Organisation;
use App\Models\Project;
use App\Models\Secret;
use App\Services\AuditLogService;
use App\Services\DotenvService;
use App\Services\SecretService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class SecretController extends Controller
{
    public function index(Request $request, Organisation $organisation, Project $project, Environment $environment): InertiaResponse|JsonResponse
    {
        Gate::authorize('viewAny', [Secret::class, $environment]);

        $secrets = $environment->secrets()->with(['creator:id,name', 'updater:id,name'])->latest()->get();
        if ($this->respondsJson($request)) {
            return Response::json(['data' => $secrets->map->only('id', 'key', 'description', 'current_version', 'created_at', 'updated_at')]);
        }

        return Inertia::render('projects/Secrets', [
            'organization' => $organisation->only('id', 'name', 'slug'),
            'project' => $project->only('id', 'name'),
            'environment' => $environment->only('id', 'name'),
            'secrets' => $secrets->map(fn (Secret $secret): array => [...$secret->only('id', 'key', 'description', 'current_version', 'created_at', 'updated_at'), 'created_by' => $secret->creator?->name, 'updated_by' => $secret->updater?->name]),
            'canManageSecrets' => $request->user()->can('create', [Secret::class, $environment]),
        ]);
    }

    public function store(StoreSecretRequest $request, Organisation $organisation, Project $project, Environment $environment, SecretService $secrets, AuditLogService $auditLogs): RedirectResponse|JsonResponse
    {
        $secret = $secrets->create($environment, $request->string('key')->toString(), $request->string('value')->toString(), $request->user(), $request->input('description'), $request->input('change_note'));
        $auditLogs->record('secret.created', $organisation, $request->user(), $secret, ['environment_id' => $environment->id], $request);

        if ($this->respondsJson($request)) {
            return Response::json(['data' => $secret->only('id', 'key', 'current_version', 'created_at', 'updated_at')], 201);
        }

        return back();
    }

    public function update(UpdateSecretRequest $request, Organisation $organisation, Project $project, Environment $environment, Secret $secret, SecretService $secrets, AuditLogService $auditLogs): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        $secret = $secrets->update($secret, $data['value'] ?? null, $request->user(), $data['description'] ?? null, $data['change_note'] ?? null, array_key_exists('description', $data));
        $auditLogs->record('secret.updated', $organisation, $request->user(), $secret, ['version' => $secret->current_version], $request);

        if ($this->respondsJson($request)) {
            return Response::json(['data' => $secret->only('id', 'key', 'current_version', 'created_at', 'updated_at')]);
        }

        return back();
    }

    public function destroy(Request $request, Organisation $organisation, Project $project, Environment $environment, Secret $secret, AuditLogService $auditLogs): RedirectResponse|\Symfony\Component\HttpFoundation\Response
    {
        Gate::authorize('delete', $secret);
        $auditLogs->record('secret.deleted', $organisation, $request->user(), $secret, [], $request);
        $secret->delete();

        return $this->respondsJson($request) ? Response::noContent() : back();
    }

    public function destroyMany(Request $request, Organisation $organisation, Project $project, Environment $environment, AuditLogService $auditLogs): RedirectResponse|\Symfony\Component\HttpFoundation\Response
    {
        Gate::authorize('write', [Secret::class, $environment]);
        $secretIds = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['required', 'string', 'ulid', 'distinct'],
        ])['ids'];
        $secrets = $environment->secrets()->whereKey($secretIds)->get();

        abort_unless($secrets->count() === count($secretIds), 404);

        DB::transaction(function () use ($secrets, $organisation, $request, $auditLogs): void {
            foreach ($secrets as $secret) {
                $auditLogs->record('secret.deleted', $organisation, $request->user(), $secret, ['bulk' => true], $request);
                $secret->delete();
            }
        });

        return $this->respondsJson($request) ? Response::noContent() : back();
    }

    public function reveal(Request $request, Organisation $organisation, Project $project, Environment $environment, Secret $secret, SecretService $secrets, AuditLogService $auditLogs): JsonResponse
    {
        Gate::authorize('reveal', $secret);
        $value = $secrets->reveal($secret);
        $auditLogs->record('secret.revealed', $organisation, $request->user(), $secret, ['version' => $secret->current_version], $request);

        return Response::json(['data' => ['value' => $value]]);
    }

    public function copy(Request $request, Organisation $organisation, Project $project, Environment $environment, Secret $secret, AuditLogService $auditLogs): JsonResponse
    {
        Gate::authorize('view', $secret);
        $auditLogs->record('secret.copied', $organisation, $request->user(), $secret, ['version' => $secret->current_version], $request);

        return Response::json(['data' => ['recorded' => true]]);
    }

    public function versions(Request $request, Organisation $organisation, Project $project, Environment $environment, Secret $secret): InertiaResponse|JsonResponse
    {
        Gate::authorize('view', $secret);
        $versions = $secret->versions()->with('creator:id,name')->latest('version')->get();
        if ($this->respondsJson($request)) {
            return Response::json(['data' => $versions->map(fn ($version): array => [
                'id' => $version->id,
                'action' => 'Version '.$version->version,
                'actor' => $version->creator->name ?? $version->actor_type ?? 'System',
                'change_note' => $version->change_note,
                'created_at' => $version->created_at,
            ])]);
        }

        return Inertia::render('projects/SecretHistory', [
            'organization' => $organisation->only('id', 'name', 'slug'),
            'project' => $project->only('id', 'name'),
            'environment' => $environment->only('id', 'name'),
            'secret' => $secret->only('id', 'key', 'description', 'current_version'),
            'history' => $versions->map(fn ($version): array => ['id' => $version->id, 'action' => 'Version '.$version->version, 'actor' => $version->creator->name ?? $version->actor_type ?? 'System', 'change_note' => $version->change_note, 'created_at' => $version->created_at]),
        ]);
    }

    public function import(Request $request, Organisation $organisation, Project $project, Environment $environment, DotenvService $dotenv, SecretService $secrets, AuditLogService $auditLogs): RedirectResponse|JsonResponse
    {
        Gate::authorize('write', [Secret::class, $environment]);
        $values = $dotenv->parse($request->validate(['contents' => ['required', 'string', 'max:1048576']])['contents']);
        DB::transaction(function () use ($environment, $values, $secrets, $request): void {
            foreach ($values as $key => $value) {
                $secret = $environment->secrets()->where('key', $key)->first();
                $secret ? $secrets->update($secret, $value, $request->user()) : $secrets->create($environment, $key, $value, $request->user());
            }
        });
        $auditLogs->record('secret.imported', $organisation, $request->user(), $environment, ['count' => count($values)], $request);

        return $this->respondsJson($request) ? Response::json(['data' => ['count' => count($values)]]) : back();
    }

    public function export(Request $request, Organisation $organisation, Project $project, Environment $environment, DotenvService $dotenv, SecretService $secrets, AuditLogService $auditLogs): \Symfony\Component\HttpFoundation\Response
    {
        Gate::authorize('viewAny', [Secret::class, $environment]);
        $format = $request->validate(['format' => ['required', Rule::in(['dotenv', 'json'])]])['format'];
        $values = $environment->secrets()->get()->mapWithKeys(fn (Secret $secret): array => [$secret->key => $secrets->reveal($secret)])->all();
        $auditLogs->record('secret.exported', $organisation, $request->user(), $environment, ['format' => $format], $request);

        return response($format === 'json' ? json_encode($values, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT)."\n" : $dotenv->dotenv($values), 200, ['Content-Type' => $format === 'json' ? 'application/json' : 'text/plain', 'Content-Disposition' => 'attachment; filename="'.Str::slug($environment->name).'.'.($format === 'json' ? 'json' : 'env').'"']);
    }

    private function respondsJson(Request $request): bool
    {
        return $request->is('api/*') || ($request->expectsJson() && ! $request->hasHeader('X-Inertia'));
    }
}
