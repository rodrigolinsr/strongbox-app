<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $keys = config('strongbox.master_keys');
        $keys = is_array($keys) && $keys !== [] ? $keys : [config('strongbox.key_version') => config('strongbox.master_key')];

        foreach ($keys as $key) {
            if (! is_string($key) || ! is_string($decodedMasterKey = base64_decode($key, true)) || strlen($decodedMasterKey) !== SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES) {
                throw new \RuntimeException('STRONGBOX_MASTER_KEYS must contain base64-encoded 32-byte keys.');
            }
        }

        if (! array_key_exists(config('strongbox.key_version'), $keys)) {
            throw new \RuntimeException('STRONGBOX_MASTER_KEY_VERSION must identify an available key.');
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        RateLimiter::for('invitation-accept', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()->id ?? $request->ip()));
        RateLimiter::for('sensitive-api', fn (Request $request) => Limit::perMinute(10)->by($request->user()->id ?? $request->ip()));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        if (! $this->app->environment('local')) {
            URL::forceScheme('https');
        }

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
