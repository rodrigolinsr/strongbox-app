<?php

namespace App\Http\Controllers;

use App\Models\Organisation;
use App\Models\Project;
use App\Models\ServiceToken;
use App\Services\ApiTokenService;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProjectServiceTokenController extends Controller
{
    public function index(Request $request, Organisation $organisation, Project $project): Response
    {
        Gate::authorize('view', $project);

        return Inertia::render('projects/ServiceTokens', [
            'organization' => $organisation->only('id', 'name', 'slug'),
            'project' => $project->only('id', 'name'),
            'environments' => $project->environments()->oldest('name')->get(['id', 'name']),
            'tokens' => $project->serviceTokens()->whereNull('revoked_at')->latest()->get(['id', 'name', 'project_id', 'environment_id', 'ability', 'last_used_at', 'expires_at', 'created_at']),
            'issuedToken' => $request->session()->get('issuedToken'),
            'canManageTokens' => $request->user()->can('update', $project),
        ]);
    }

    public function store(Request $request, Organisation $organisation, Project $project, ApiTokenService $tokens, AuditLogService $auditLogs): RedirectResponse
    {
        Gate::authorize('update', $project);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'environment_id' => ['nullable', Rule::exists('environments', 'id')->where('project_id', $project->id)],
            'ability' => ['required', Rule::in(['read', 'write', 'read-write'])],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);
        $issued = $tokens->issueService([...$data, 'project_id' => $project->id, 'created_by' => $request->user()->id]);
        $auditLogs->record('service_token.created', $organisation, $request->user(), $project, ['ability' => $data['ability'], 'project_id' => $project->id, 'environment_id' => $data['environment_id'] ?? null], $request);

        return to_route('organisations.projects.service-tokens.index', [$organisation, $project])->with('issuedToken', $issued['plain_text_token']);
    }

    public function destroy(Request $request, Organisation $organisation, Project $project, ServiceToken $serviceToken, AuditLogService $auditLogs): RedirectResponse
    {
        Gate::authorize('update', $project);
        $serviceToken->update(['revoked_at' => now()]);
        $auditLogs->record('service_token.revoked', $organisation, $request->user(), $serviceToken, ['project_id' => $project->id], $request);

        return back();
    }
}
