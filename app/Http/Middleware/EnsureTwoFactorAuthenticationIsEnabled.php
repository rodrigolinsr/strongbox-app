<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Fortify\Features;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorAuthenticationIsEnabled
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! app()->isProduction()
            || ! Features::enabled(Features::twoFactorAuthentication())
            || $user === null
            || $user->hasEnabledTwoFactorAuthentication()
            || ! $request->session()->get('two_factor_enrollment_required', false)
            || $request->routeIs([
                'security.*',
                'two-factor.*',
                'password.confirm',
                'password.confirm.store',
                'password.confirmation',
                'user-password.update',
                'logout',
            ])) {
            return $next($request);
        }

        Inertia::flash('toast', [
            'type' => 'warning',
            'message' => __('Set up two-factor authentication to continue.'),
        ]);

        return to_route('security.edit');
    }
}
