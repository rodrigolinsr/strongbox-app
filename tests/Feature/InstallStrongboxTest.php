<?php

use App\Models\Organisation;
use App\Models\OrganisationMember;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('it creates the first owner and organisation from named options', function () {
    $this->artisan('strongbox:install', [
        '--name' => 'StrongBox Owner',
        '--email' => 'owner@example.test',
        '--organisation' => 'StrongBox',
    ])
        ->expectsQuestion('Owner password', 'password')
        ->expectsOutputToContain('StrongBox is ready.')
        ->assertSuccessful();

    $owner = User::query()->where('email', 'owner@example.test')->sole();
    $organisation = Organisation::query()->where('slug', 'strongbox')->sole();

    expect($organisation->created_by)->toBe($owner->id)
        ->and($organisation->members()->whereKey($owner)->firstOrFail()->pivot->role)->toBe(OrganisationMember::RoleOwner)
        ->and(Hash::check('password', $owner->password))->toBeTrue();
});

test('it is idempotent', function () {
    $parameters = [
        '--name' => 'StrongBox Owner',
        '--email' => 'owner@example.test',
        '--organisation' => 'StrongBox',
    ];

    $this->artisan('strongbox:install', $parameters)->expectsQuestion('Owner password', 'password')->assertSuccessful();
    $this->artisan('strongbox:install', $parameters)->expectsQuestion('Owner password', 'another-password')->assertSuccessful();

    expect(User::count())->toBe(1)
        ->and(Organisation::count())->toBe(1);
});
