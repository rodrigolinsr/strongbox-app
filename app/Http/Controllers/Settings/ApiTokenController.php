<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\PersonalAccessToken;
use App\Services\ApiTokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ApiTokenController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('settings/ApiTokens', [
            'tokens' => $request->user()->personalAccessTokens()->whereNull('revoked_at')->latest()->get(['id', 'name', 'abilities', 'last_used_at', 'expires_at', 'created_at']),
            'issuedToken' => $request->session()->get('issuedToken'),
        ]);
    }

    public function store(Request $request, ApiTokenService $tokens): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);
        $issued = $tokens->issuePersonal($request->user(), $data['name'], ['*'], null);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Personal API token created.')]);

        return to_route('api-tokens.index')->with('issuedToken', $issued['plain_text_token']);
    }

    public function destroy(Request $request, PersonalAccessToken $token): RedirectResponse
    {
        abort_unless($token->user_id === $request->user()->id, 404);
        $token->update(['revoked_at' => now()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Personal API token revoked.')]);

        return back();
    }
}
