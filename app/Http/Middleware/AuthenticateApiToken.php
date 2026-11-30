<?php

namespace App\Http\Middleware;

use App\Models\PersonalAccessToken;
use App\Models\ServiceToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        if (! $token && $request->user()) {
            return $next($request);
        }
        $actor = is_string($token) && str_starts_with($token, 'sbx_')
            ? PersonalAccessToken::query()->where('token_hash', hash('sha256', $token))->first() ?? ServiceToken::query()->where('token_hash', hash('sha256', $token))->first()
            : null;

        if (! $actor || $actor->revoked_at || ($actor->expires_at && $actor->expires_at->isPast())) {
            return response()->json(['error' => ['code' => 'unauthenticated', 'message' => 'Authentication is required.', 'request_id' => $request->attributes->get('request_id')]], 401);
        }

        $actor->forceFill(['last_used_at' => now()])->save();
        $request->attributes->set('api_token', $actor);
        if ($actor instanceof PersonalAccessToken) {
            Auth::guard()->setUser($actor->user);
            $request->setUserResolver(fn () => $actor->user);
        } else {
            Auth::guard()->forgetUser();
            $request->setUserResolver(fn () => null);
        }

        return $next($request);
    }
}
