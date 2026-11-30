<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class TwoFactorAuthenticationController extends Controller
{
    public function show(Request $request): Response
    {
        abort_unless(Features::enabled(Features::twoFactorAuthentication()), 404);

        $user = $this->user($request);
        $setupInProgress = ! is_null($user->two_factor_secret)
            && is_null($user->two_factor_confirmed_at);
        $justConfirmed = $request->session()->get('status') === Fortify::TWO_FACTOR_AUTHENTICATION_CONFIRMED;

        return Inertia::render('settings/TwoFactorSetup', [
            'twoFactorEnabled' => $user->hasEnabledTwoFactorAuthentication(),
            'twoFactorRequired' => app()->isProduction(),
            'setupInProgress' => $setupInProgress,
            'qrCodeSvg' => $setupInProgress ? $user->twoFactorQrCodeSvg() : null,
            'setupKey' => $setupInProgress
                ? Fortify::currentEncrypter()->decrypt($user->two_factor_secret)
                : null,
            'recoveryCodes' => $justConfirmed ? $user->recoveryCodes() : [],
        ]);
    }

    public function reset(
        Request $request,
        DisableTwoFactorAuthentication $disableTwoFactorAuthentication,
        EnableTwoFactorAuthentication $enableTwoFactorAuthentication,
    ): RedirectResponse {
        abort_unless(Features::enabled(Features::twoFactorAuthentication()), 404);

        $user = $this->user($request);

        DB::transaction(function () use ($user, $disableTwoFactorAuthentication, $enableTwoFactorAuthentication): void {
            $disableTwoFactorAuthentication($user);
            $enableTwoFactorAuthentication($user);
        });

        if (app()->isProduction()) {
            $request->session()->put('two_factor_enrollment_required', true);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('A new authenticator key is ready to scan.'),
        ]);

        return to_route('security.two-factor.setup');
    }

    public function recoveryCodes(Request $request): Response
    {
        abort_unless(Features::enabled(Features::twoFactorAuthentication()), 404);

        $user = $this->user($request);

        abort_unless($user->hasEnabledTwoFactorAuthentication(), 404);

        return Inertia::render('settings/RecoveryCodes', [
            'recoveryCodes' => $user->recoveryCodes(),
        ]);
    }

    private function user(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        return $user;
    }
}
