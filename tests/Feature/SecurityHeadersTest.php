<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Logging\RedactSensitiveData;
use Illuminate\Log\Logger;
use Monolog\Handler\TestHandler;
use Monolog\Logger as Monolog;

test('adds security headers to responses', function () {
    $this->app['router']->get('/security-header-test', fn () => response()->noContent())
        ->middleware(AddSecurityHeaders::class);

    $response = $this->get('/security-header-test');

    $response->assertNoContent()
        ->assertHeader('Content-Security-Policy', "default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self' data:")
        ->assertHeader('Permissions-Policy', 'camera=(), geolocation=(), microphone=(), payment=()')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY');
});

test('generates secure asset URLs outside local environments', function () {
    expect(parse_url(asset('build/assets/app.js'), PHP_URL_SCHEME))
        ->toBe('https');
});

test('redacts sensitive logging context', function () {
    $handler = new TestHandler;
    $logger = new Logger(new Monolog('test', [$handler]));

    app(RedactSensitiveData::class)($logger);
    $logger->info('Request failed', [
        'access_token' => 'secret-token',
        'request' => ['password' => 'secret-password'],
        'request_id' => 'safe-value',
    ]);

    expect($handler->getRecords()[0]->context)->toBe([
        'access_token' => '[REDACTED]',
        'request' => ['password' => '[REDACTED]'],
        'request_id' => 'safe-value',
    ]);
});

test('adds HSTS to secure responses', function () {
    $this->app['router']->get('/secure-security-header-test', fn () => response()->noContent())
        ->middleware(AddSecurityHeaders::class);

    $this->get('https://localhost/secure-security-header-test')
        ->assertNoContent()
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
});

test('allows the Vite development server only in local environments', function () {
    $this->app->detectEnvironment(fn () => 'local');
    $this->app['router']->get('/local-security-header-test', fn () => response()->noContent())
        ->middleware(AddSecurityHeaders::class);

    $this->get('/local-security-header-test')
        ->assertHeader('Content-Security-Policy', "default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'; script-src 'self' 'unsafe-inline' http://localhost:5173; style-src 'self' 'unsafe-inline' http://localhost:5173; connect-src 'self' http://localhost:5173 ws://localhost:5173; img-src 'self' data:; font-src 'self' data:");
});
