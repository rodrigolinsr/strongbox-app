<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;

test('security page is displayed', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('security.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Security')
            ->where('canManageTwoFactor', true)
            ->where('twoFactorRequired', false)
            ->where('twoFactorEnabled', false),
        );
});

test('security page renders without two factor when feature is disabled', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    config(['fortify.features' => []]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('security.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Security')
            ->where('canManageTwoFactor', false)
            ->missing('twoFactorEnabled')
            ->missing('twoFactorRequired')
            ->missing('requiresConfirmation'),
        );
});

test('password can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('security.edit'));

    expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue();
});

test('correct password must be provided to update password', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response
        ->assertSessionHasErrors('current_password')
        ->assertRedirect(route('security.edit'));
});

test('active database sessions are displayed on the security page', function () {
    config(['session.driver' => 'database']);

    $user = User::factory()->create();
    DB::table('sessions')->insert([
        'id' => 'another-session',
        'user_id' => $user->id,
        'ip_address' => '203.0.113.10',
        'user_agent' => 'Test browser',
        'payload' => '',
        'last_activity' => now()->timestamp,
    ]);

    $this->actingAs($user)
        ->get(route('security.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Security')
            ->where('canManageSessions', true)
            ->has('sessions', 1)
            ->where('sessions.0.ip_address', '203.0.113.10')
            ->where('sessions.0.is_current', false),
        );
});

test('a user can revoke one of their other sessions', function () {
    config(['session.driver' => 'database']);

    $user = User::factory()->create();
    DB::table('sessions')->insert([
        'id' => 'another-session',
        'user_id' => $user->id,
        'ip_address' => null,
        'user_agent' => null,
        'payload' => '',
        'last_activity' => now()->timestamp,
    ]);

    $this->actingAs($user)
        ->delete(route('security.sessions.destroy', 'another-session'))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(DB::table('sessions')->where('id', 'another-session')->exists())->toBeFalse();
});

test('the current password is required to revoke all other sessions', function () {
    config(['session.driver' => 'database']);

    $user = User::factory()->create();
    DB::table('sessions')->insert([
        'id' => 'another-session',
        'user_id' => $user->id,
        'ip_address' => null,
        'user_agent' => null,
        'payload' => '',
        'last_activity' => now()->timestamp,
    ]);

    $this->actingAs($user)
        ->from(route('security.edit'))
        ->delete(route('security.sessions.destroy-other'), ['password' => 'incorrect'])
        ->assertSessionHasErrors('password')
        ->assertRedirect(route('security.edit'));

    expect(DB::table('sessions')->where('id', 'another-session')->exists())->toBeTrue();
});
