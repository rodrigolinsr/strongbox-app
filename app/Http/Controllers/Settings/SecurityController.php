<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\PasswordUpdateRequest;
use App\Http\Requests\Settings\TwoFactorAuthenticationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Features;

class SecurityController extends Controller
{
    /**
     * Show the user's security settings page.
     */
    public function edit(TwoFactorAuthenticationRequest $request): Response
    {
        $canManageTwoFactor = Features::enabled(Features::twoFactorAuthentication());

        $props = [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
            'sessions' => $this->sessions($request),
            'canManageSessions' => config('session.driver') === 'database',
            'canManageTwoFactor' => $canManageTwoFactor,
        ];

        if ($canManageTwoFactor) {
            $props['twoFactorRequired'] = app()->isProduction();
            $props['twoFactorEnabled'] = $request->user()->hasEnabledTwoFactorAuthentication();
            $props['twoFactorSetupInProgress'] = ! is_null($request->user()->two_factor_secret)
                && is_null($request->user()->two_factor_confirmed_at);
        }

        return Inertia::render('settings/Security', $props);
    }

    /**
     * Update the user's password.
     */
    public function update(PasswordUpdateRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->password,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Password updated.')]);

        return back();
    }

    /**
     * Revoke one of the user's other database-backed sessions.
     */
    public function destroySession(Request $request, string $session): RedirectResponse
    {
        abort_unless(config('session.driver') === 'database', 404);
        abort_if(hash_equals($request->session()->getId(), $session), 422);

        $deleted = DB::table(config('session.table', 'sessions'))
            ->where('id', $session)
            ->where('user_id', $request->user()->id)
            ->delete();

        abort_unless($deleted === 1, 404);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Session signed out.')]);

        return back();
    }

    /**
     * Revoke all of the user's sessions except the current browser.
     */
    public function destroyOtherSessions(Request $request): RedirectResponse
    {
        abort_unless(config('session.driver') === 'database', 404);

        $request->validate(['password' => ['required', 'string']]);

        if (! Hash::check($request->string('password')->toString(), $request->user()->password)) {
            throw ValidationException::withMessages([
                'password' => __('The password is incorrect.'),
            ]);
        }

        DB::table(config('session.table', 'sessions'))
            ->where('user_id', $request->user()->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Other sessions signed out.')]);

        return back();
    }

    /**
     * @return array<int, array{id: string, ip_address: string|null, user_agent: string|null, last_active_at: string, is_current: bool}>
     */
    private function sessions(Request $request): array
    {
        if (config('session.driver') !== 'database') {
            return [];
        }

        $currentSessionId = $request->session()->getId();
        $activeSince = now()->subMinutes((int) config('session.lifetime', 120))->getTimestamp();

        return DB::table(config('session.table', 'sessions'))
            ->where('user_id', $request->user()->id)
            ->where('last_activity', '>=', $activeSince)
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(fn (object $session): array => [
                'id' => $session->id,
                'ip_address' => $session->ip_address,
                'user_agent' => $session->user_agent,
                'last_active_at' => now()->setTimestamp($session->last_activity)->toIso8601String(),
                'is_current' => hash_equals($currentSessionId, $session->id),
            ])
            ->all();
    }
}
