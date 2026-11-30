<?php

namespace App\Http\Controllers;

use App\Http\Requests\SwitchOrganisationRequest;
use App\Http\Requests\UpdateOrganisationRequest;
use App\Models\Organisation;
use App\Models\Project;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrganisationController extends Controller
{
    public function dashboard(Request $request, Organisation $organisation): Response
    {
        $this->authorize('view', $organisation);
        $user = $request->user();

        return Inertia::render('organizations/Dashboard', [
            'organization' => $organisation->only('id', 'name', 'slug'),
            'memberCount' => $organisation->members()->count(),
            'pendingInvitationCount' => $organisation->invitations()->whereNull('accepted_at')->whereNull('revoked_at')->where('expires_at', '>', now())->count(),
            'projectCount' => $organisation->projects()
                ->when(! $organisation->isOwner($user), fn ($query) => $query->whereHas('members', fn ($members) => $members->whereKey($user)))
                ->count(),
            'canCreateProjects' => $user->can('create', [Project::class, $organisation]),
        ]);
    }

    public function settings(Request $request, Organisation $organisation): Response
    {
        Gate::authorize('view', $organisation);

        return Inertia::render('organizations/Settings', [
            'organization' => $organisation->only('id', 'name', 'slug', 'created_at'),
            'stats' => [
                'members' => $organisation->members()->count(),
                'projects' => $organisation->projects()->count(),
            ],
            'can' => [
                'update' => $request->user()->can('update', $organisation),
                'delete' => $request->user()->can('delete', $organisation),
            ],
        ]);
    }

    public function update(UpdateOrganisationRequest $request, Organisation $organisation, AuditLogService $auditLogs): RedirectResponse
    {
        $organisation->update($request->validated());
        $auditLogs->record('organisation.updated', $organisation, $request->user(), $organisation, $request->validated(), $request);

        return back();
    }

    public function destroy(Request $request, Organisation $organisation, AuditLogService $auditLogs): RedirectResponse
    {
        Gate::authorize('delete', $organisation);

        DB::transaction(function () use ($request, $organisation, $auditLogs): void {
            $auditLogs->record('organisation.deleted', $organisation, $request->user(), $organisation, [
                'name' => $organisation->name,
                'slug' => $organisation->slug,
                'members' => $organisation->members()->count(),
                'projects' => $organisation->projects()->count(),
            ], $request);

            $organisation->delete();
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Organization deleted.',
        ]);

        $nextOrganisation = $request->user()->organisations()->first();

        if ($nextOrganisation !== null) {
            $request->session()->put('current_organisation_id', $nextOrganisation->id);

            return to_route('organisations.dashboard', $nextOrganisation);
        }

        $request->session()->forget('current_organisation_id');

        return to_route('dashboard');
    }

    public function members(Request $request, Organisation $organisation): Response
    {
        $this->authorize('view', $organisation);
        $canManageMembers = $request->user()->can('manageMembers', $organisation);

        return Inertia::render('organizations/Members', [
            'organization' => $organisation->only('id', 'name', 'slug'),
            'canManageMembers' => $canManageMembers,
            'members' => $organisation->members()->get()->map(fn ($user) => [
                ...$user->only('id', 'name', 'email'),
                'role' => $user->pivot->role,
                'joined_at' => $user->pivot->created_at,
                'is_current_user' => $user->is($request->user()),
            ]),
            'invitations' => $canManageMembers
                ? $organisation->invitations()
                    ->whereNull('accepted_at')
                    ->whereNull('revoked_at')
                    ->where('expires_at', '>', now())
                    ->latest()
                    ->get(['id', 'email', 'role', 'created_at', 'expires_at'])
                : [],
        ]);
    }

    public function switch(SwitchOrganisationRequest $request, Organisation $organisation): RedirectResponse
    {
        $request->session()->put('current_organisation_id', $organisation->id);

        return to_route('organisations.dashboard', $organisation);
    }
}
