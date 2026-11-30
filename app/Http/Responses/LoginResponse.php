<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        $requiresEnrollment = app()->isProduction()
            && Features::enabled(Features::twoFactorAuthentication())
            && ! $request->user()->hasEnabledTwoFactorAuthentication();

        if ($requiresEnrollment) {
            $request->session()->put('two_factor_enrollment_required', true);
        }

        if ($request->wantsJson()) {
            return response()->json(['two_factor' => false]);
        }

        if ($requiresEnrollment) {
            return to_route('security.edit');
        }

        return redirect()->intended(Fortify::redirects('login'));
    }
}
