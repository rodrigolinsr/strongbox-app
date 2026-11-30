<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\AuditLog;
use App\Models\Organisation;
use App\Models\Project;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index(Request $request, Organisation $organisation): Response
    {
        Gate::authorize('view', $organisation);

        return Inertia::render('projects/Index', [
            'organization' => $organisation->only('id', 'name', 'slug'),
            'projects' => $organisation->projects()->withCount(['environments', 'members'])->get()->filter(fn (Project $project): bool => $project->canView($request->user()))->values()->map(fn (Project $project) => [...$project->only('id', 'name', 'description'), 'environment_count' => $project->environments_count, 'member_count' => $project->members_count, 'can' => ['update' => $request->user()->can('update', $project)]]),
            'canCreateProjects' => $request->user()->can('create', [Project::class, $organisation]),
        ]);
    }

    public function store(StoreProjectRequest $request, Organisation $organisation, AuditLogService $auditLogs): RedirectResponse
    {
        $project = $organisation->projects()->create($request->validated());
        $auditLogs->record('project.created', $organisation, $request->user(), $project, [], $request);

        return to_route('organisations.projects.settings', [$organisation, $project]);
    }

    public function show(Request $request, Organisation $organisation, Project $project): Response
    {
        Gate::authorize('view', $project);

        return Inertia::render('projects/Overview', [
            'organization' => $organisation->only('id', 'name', 'slug'),
            'project' => $project->only('id', 'name', 'description'),
            'environments' => $project->environments()->withCount('secrets')->get()->map(fn ($environment): array => [...$environment->only('id', 'name'), 'secret_count' => $environment->secrets_count]),
            'memberCount' => $project->members()->count(),
            'tokenCount' => $project->serviceTokens()->whereNull('revoked_at')->count(),
            'activity' => AuditLog::query()->where('organisation_id', $organisation->id)->where('metadata->project_id', $project->id)->with('actor:id,name')->latest()->limit(5)->get()->map(fn (AuditLog $entry): array => ['id' => $entry->id, 'action' => $entry->event, 'actor' => $entry->actor?->name, 'created_at' => $entry->created_at->toISOString()]),
        ]);
    }

    public function create(Organisation $organisation): Response
    {
        Gate::authorize('create', [Project::class, $organisation]);

        return Inertia::render('projects/Create', [
            'organization' => $organisation->only('id', 'name', 'slug'),
        ]);
    }

    public function settings(Request $request, Organisation $organisation, Project $project): Response
    {
        Gate::authorize('view', $project);

        return Inertia::render('projects/Settings', [
            'organization' => $organisation->only('id', 'name', 'slug'),
            'project' => $project->only('id', 'name', 'description'),
            'can' => ['update' => $request->user()->can('update', $project), 'delete' => $request->user()->can('delete', $project)],
        ]);
    }

    public function update(UpdateProjectRequest $request, Organisation $organisation, Project $project, AuditLogService $auditLogs): RedirectResponse
    {
        $project->update($request->validated());
        $auditLogs->record('project.updated', $organisation, $request->user(), $project, $request->validated(), $request);

        return back();
    }

    public function destroy(Request $request, Organisation $organisation, Project $project, AuditLogService $auditLogs): RedirectResponse
    {
        Gate::authorize('delete', $project);
        $auditLogs->record('project.deleted', $organisation, $request->user(), $project, [], $request);
        $project->delete();

        return to_route('organisations.projects.index', $organisation);
    }
}
