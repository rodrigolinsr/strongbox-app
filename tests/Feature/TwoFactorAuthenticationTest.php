<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

test('production users without two factor authentication must enroll after logging in', function () {
    $this->app->instance('env', 'production');
    $user = User::factory()->create();

    $this->withSession(['_token' => 'test-csrf-token'])
        ->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
            '_token' => 'test-csrf-token',
        ])
        ->assertRedirect(route('security.edit'))
        ->assertSessionHas('two_factor_enrollment_required', true);

    $this
        ->get(route('dashboard'))
        ->assertRedirect(route('security.edit'));

    $this
        ->get(route('security.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('twoFactorRequired', true));
});

test('production JSON login also marks the session for two factor enrollment', function () {
    $this->app->instance('env', 'production');
    $user = User::factory()->create();

    $this->withSession(['_token' => 'test-csrf-token'])
        ->postJson(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
            '_token' => 'test-csrf-token',
        ])
        ->assertOk()
        ->assertExactJson(['two_factor' => false])
        ->assertSessionHas('two_factor_enrollment_required', true);

    $this->get(route('dashboard'))->assertRedirect(route('security.edit'));
});

test('non-production users can open the workspace with a prior enrollment flag', function (string $environment) {
    $this->app->instance('env', $environment);

    $this->actingAs(User::factory()->create())
        ->withSession(['two_factor_enrollment_required' => true])
        ->get(route('dashboard'))
        ->assertOk();
})->with(['local', 'staging']);

test('authenticator setup is offered outside production', function () {
    $this->actingAs(User::factory()->create())
        ->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->get(route('security.two-factor.setup'))
        ->assertInertia(fn (Assert $page) => $page->where('twoFactorRequired', false));
});

test('users with confirmed two factor authentication can access the workspace', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk();
});

test('two factor setup requires a recent password confirmation', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('security.two-factor.setup'))
        ->assertRedirect(route('password.confirm'));
});

test('a user can enable and confirm two factor authentication', function () {
    $user = User::factory()->create();
    $passwordConfirmedAt = ['auth.password_confirmed_at' => now()->timestamp];

    $this->actingAs($user)
        ->withSession($passwordConfirmedAt)
        ->from(route('security.two-factor.setup'))
        ->post(route('two-factor.enable'))
        ->assertRedirect(route('security.two-factor.setup'));

    $user->refresh();

    expect($user->two_factor_secret)->not->toBeNull()
        ->and($user->two_factor_recovery_codes)->not->toBeNull()
        ->and($user->two_factor_confirmed_at)->toBeNull();

    $secret = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);
    $code = app(Google2FA::class)->getCurrentOtp($secret);

    $this->actingAs($user)
        ->withSession($passwordConfirmedAt)
        ->from(route('security.two-factor.setup'))
        ->post(route('two-factor.confirm'), ['code' => $code])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('security.two-factor.setup'));

    expect($user->refresh()->hasEnabledTwoFactorAuthentication())->toBeTrue();
});

test('replacing an enabled authenticator requires re-enrollment in production', function (string $environment) {
    $this->app->instance('env', $environment);
    $user = User::factory()->create();
    app(EnableTwoFactorAuthentication::class)($user);
    $originalSecret = $user->two_factor_secret;
    $user->forceFill(['two_factor_confirmed_at' => now()])->save();

    $response = $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => now()->timestamp, '_token' => 'test-csrf-token'])
        ->post(route('security.two-factor.reset'), ['_token' => 'test-csrf-token'])
        ->assertRedirect(route('security.two-factor.setup'));

    $user->refresh();

    expect($user->two_factor_secret)->not->toBe($originalSecret)
        ->and($user->two_factor_recovery_codes)->not->toBeNull()
        ->and($user->two_factor_confirmed_at)->toBeNull();

    if ($environment === 'production') {
        $response->assertSessionHas('two_factor_enrollment_required', true);
        $this->get(route('dashboard'))->assertRedirect(route('security.edit'));
    } else {
        $response->assertSessionMissing('two_factor_enrollment_required');
        $this->get(route('dashboard'))->assertOk();
    }
})->with(['production', 'testing']);

test('recovery codes can complete the login challenge and are single use', function () {
    $user = User::factory()->withTwoFactor()->create();
    $oldRecoveryCodes = $user->two_factor_recovery_codes;

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
        'remember' => '1',
    ])->assertRedirect(route('two-factor.login'));

    $this->get(route('two-factor.login'))
        ->assertInertia(fn (Assert $page) => $page->component('auth/TwoFactorChallenge'));

    $this->post(route('two-factor.login.store'), [
        'recovery_code' => 'recovery-code',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
    expect($user->refresh()->two_factor_recovery_codes)->not->toBe($oldRecoveryCodes);
});

test('recovery codes require a recent password confirmation', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->actingAs($user)
        ->get(route('security.two-factor.recovery-codes'))
        ->assertRedirect(route('password.confirm'));
});
