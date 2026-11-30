<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\Organisation;
use App\Models\OrganisationInvitation;
use App\Models\OrganisationMember;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
            'stats' => [
                'organizations' => $request->user()->organisations()->count(),
                'projects' => $request->user()->projects()->count(),
                'apiTokens' => $request->user()->personalAccessTokens()->whereNull('revoked_at')->count(),
            ],
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        DB::transaction(function () use ($user): void {
            Organisation::query()
                ->where('created_by', $user->id)
                ->each(function (Organisation $organisation) use ($user): void {
                    $replacementOwner = $organisation->members()
                        ->whereKeyNot($user->id)
                        ->wherePivot('role', OrganisationMember::RoleOwner)
                        ->firstOrFail();

                    $organisation->update(['created_by' => $replacementOwner->id]);
                });

            OrganisationInvitation::query()
                ->where('invited_by', $user->id)
                ->with('organisation.members')
                ->each(function (OrganisationInvitation $invitation) use ($user): void {
                    $replacementOwner = $invitation->organisation->members
                        ->first(fn ($member): bool => $member->id !== $user->id
                            && $member->pivot->role === OrganisationMember::RoleOwner);

                    if ($replacementOwner === null) {
                        $invitation->delete();

                        return;
                    }

                    $invitation->update(['invited_by' => $replacementOwner->id]);
                });

            $user->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
