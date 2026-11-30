<?php

namespace App\Http\Controllers;

use App\Http\Requests\RemoveOrganisationMemberRequest;
use App\Http\Requests\UpdateOrganisationMemberRequest;
use App\Models\Organisation;
use App\Models\OrganisationMember;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class OrganisationMemberController extends Controller
{
    public function update(UpdateOrganisationMemberRequest $request, Organisation $organisation, User $user, AuditLogService $auditLogs): RedirectResponse
    {
        abort_unless($organisation->members()->whereKey($user)->exists(), 404);

        DB::transaction(function () use ($request, $organisation, $user, $auditLogs): void {
            $organisation = Organisation::query()->lockForUpdate()->findOrFail($organisation->id);
            $membership = $organisation->members()->whereKey($user)->lockForUpdate()->firstOrFail()->pivot;
            abort_if($membership->getAttribute('role') === OrganisationMember::RoleOwner && $request->validated('role') !== OrganisationMember::RoleOwner && $organisation->ownerCount() === 1, 422, 'An organisation must retain an owner.');
            $organisation->members()->updateExistingPivot($user, ['role' => $request->validated('role')]);
            $auditLogs->record('organisation.member.role_updated', $organisation, $request->user(), $user, ['role' => $request->validated('role')], $request);
        });

        return back();
    }

    public function destroy(RemoveOrganisationMemberRequest $request, Organisation $organisation, User $user, AuditLogService $auditLogs): RedirectResponse
    {
        abort_unless($organisation->members()->whereKey($user)->exists(), 404);

        DB::transaction(function () use ($request, $organisation, $user, $auditLogs): void {
            $organisation = Organisation::query()->lockForUpdate()->findOrFail($organisation->id);
            $membership = $organisation->members()->whereKey($user)->lockForUpdate()->firstOrFail()->pivot;
            abort_if($membership->getAttribute('role') === OrganisationMember::RoleOwner && $organisation->ownerCount() === 1, 422, 'An organisation must retain an owner.');

            $projects = $organisation->projects()
                ->whereHas('members', fn ($members) => $members->whereKey($user))
                ->get();

            $projects->each(fn ($project) => $project->members()->detach($user));
            $organisation->members()->detach($user);
            $auditLogs->record('organisation.member.removed', $organisation, $request->user(), $user, [
                'project_memberships_removed' => $projects->count(),
            ], $request);
        });

        return back();
    }
}
