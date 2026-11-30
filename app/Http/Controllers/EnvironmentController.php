<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEnvironmentRequest;
use App\Models\Environment;
use App\Models\Organisation;
use App\Models\Project;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class EnvironmentController extends Controller
{
    public function index(Request $request, Organisation $organisation, Project $project): Response
    {
        Gate::authorize('view', $project);

        return Inertia::render('projects/Environments', [
            'organization' => $organisation->only('id', 'name', 'slug'),
            'project' => $project->only('id', 'name', 'description'),
            'environments' => $project->environments()->withCount('secrets')->latest()->get()->map(fn (Environment $environment): array => [...$environment->only('id', 'name', 'created_at'), 'secret_count' => $environment->secrets_count]),
            'canManageEnvironments' => $request->user()->can('create', [Environment::class, $project]),
        ]);
    }

    public function store(StoreEnvironmentRequest $request, Organisation $organisation, Project $project, AuditLogService $auditLogs): RedirectResponse
    {
        $environment = $project->environments()->create($request->validated());
        $auditLogs->record('environment.created', $organisation, $request->user(), $environment, ['project_id' => $project->id], $request);

        return back();
    }

    public function destroy(Request $request, Organisation $organisation, Project $project, Environment $environment, AuditLogService $auditLogs): RedirectResponse
    {
        Gate::authorize('delete', $environment);
        $auditLogs->record('environment.deleted', $organisation, $request->user(), $environment, ['project_id' => $project->id], $request);
        $environment->delete();

        return back();
    }
}
