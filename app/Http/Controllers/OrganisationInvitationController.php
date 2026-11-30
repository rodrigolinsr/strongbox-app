<?php

namespace App\Http\Controllers;

use App\Actions\ManageOrganisationInvitation;
use App\Http\Requests\AcceptOrganisationInvitationRequest;
use App\Http\Requests\RevokeOrganisationInvitationRequest;
use App\Http\Requests\StoreOrganisationInvitationRequest;
use App\Models\Organisation;
use App\Models\OrganisationInvitation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class OrganisationInvitationController extends Controller
{
    public function show(string $token, ManageOrganisationInvitation $invitations): Response
    {
        $invitation = $invitations->findUsable($token);

        return Inertia::render('invitations/Accept', $invitation === null ? ['status' => 'invalid'] : [
            'invitation' => ['token' => $token, 'email' => $invitation->email, 'role' => $invitation->role, 'organization' => $invitation->organisation->only('id', 'name', 'slug')],
        ]);
    }

    public function store(StoreOrganisationInvitationRequest $request, Organisation $organisation, ManageOrganisationInvitation $invitations): JsonResponse|RedirectResponse
    {
        ['invitation' => $invitation, 'token' => $token] = $invitations->create($organisation, $request->user(), $request->validated('email'));
        $url = route('organisation-invitations.show', ['token' => $token]);

        if ($request->boolean('send_mail')) {
            Mail::raw("You have been invited to join {$organisation->name}: {$url}", fn ($mail) => $mail->to($invitation->email)->subject("Invitation to {$organisation->name}"));
        }

        return $request->expectsJson()
            ? response()->json(['invitation' => $invitation, 'url' => $url], 201)
            : back()->with('invitation_url', $url);
    }

    public function destroy(RevokeOrganisationInvitationRequest $request, Organisation $organisation, OrganisationInvitation $invitation, ManageOrganisationInvitation $invitations): RedirectResponse
    {
        $invitations->revoke($invitation, $request->user());

        return back();
    }

    public function accept(AcceptOrganisationInvitationRequest $request, ManageOrganisationInvitation $invitations): JsonResponse|RedirectResponse
    {
        $user = $invitations->accept($request->validated('token'), $request->user(), [
            'name' => $request->validated('name'),
            'password' => $request->validated('password'),
        ]);

        return $request->expectsJson()
            ? response()->json(['user' => $user])
            : ($request->user() === null ? to_route('login')->with('status', 'Invitation accepted. Please sign in.') : to_route('dashboard'));
    }
}
