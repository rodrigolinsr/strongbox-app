<?php

namespace App\Http\Controllers;

use App\Http\Requests\RemoveProjectMemberRequest;
use App\Http\Requests\StoreProjectMemberRequest;
use App\Http\Requests\UpdateProjectMemberRequest;
use App\Models\Organisation;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProjectMemberController extends Controller
{
    public function index(Request $request, Organisation $organisation, Project $project): Response
    {
        Gate::authorize('view', $project);
        $canManageMembers = $request->user()->can('manageMembers', $project);

        return Inertia::render('projects/Members', [
            'organization' => $organisation->only('id', 'name', 'slug'),
            'project' => $project->only('id', 'name'),
            'canManageMembers' => $canManageMembers,
            'members' => $project->members()->get()->map(fn (User $user) => [
                ...$user->only('id', 'name', 'email'),
                'role' => $user->pivot->role,
                'joined_at' => $user->pivot->created_at?->toIso8601String(),
                'is_current_user' => $user->is($request->user()),
            ]),
            'organisationMembers' => $canManageMembers ? $organisation->members()->get(['users.id', 'users.name', 'users.email']) : [],
        ]);
    }

    public function store(StoreProjectMemberRequest $request, Organisation $organisation, Project $project, AuditLogService $auditLogs): RedirectResponse
    {
        $user = User::query()->whereKey($request->validated('user_id'))->firstOrFail();
        $project->members()->syncWithoutDetaching([$user->id => ['role' => $request->validated('role')]]);
        $auditLogs->record('project.member.added', $organisation, $request->user(), $user, ['project_id' => $project->id, 'role' => $request->validated('role')], $request);

        return back();
    }

    public function update(UpdateProjectMemberRequest $request, Organisation $organisation, Project $project, User $member, AuditLogService $auditLogs): RedirectResponse
    {
        $project->members()->updateExistingPivot($member, ['role' => $request->validated('role')]);
        $auditLogs->record('project.member.role_updated', $organisation, $request->user(), $member, ['project_id' => $project->id, 'role' => $request->validated('role')], $request);

        return back();
    }

    public function destroy(RemoveProjectMemberRequest $request, Organisation $organisation, Project $project, User $member, AuditLogService $auditLogs): RedirectResponse
    {
        $project->members()->detach($member);
        $auditLogs->record('project.member.removed', $organisation, $request->user(), $member, ['project_id' => $project->id], $request);

        return back();
    }
}
