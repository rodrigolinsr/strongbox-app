<?php

use App\Models\Organisation;
use App\Models\OrganisationMember;
use App\Models\Project;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('the first organisation is shared when none is selected', function () {
    $user = User::factory()->create();
    $organisation = Organisation::factory()->create(['created_by' => $user->id]);
    $organisation->members()->attach($user, ['role' => OrganisationMember::RoleOwner]);

    $this->actingAs($user)
        ->get(route('organisations.dashboard', $organisation))
        ->assertInertia(fn (Assert $page) => $page
            ->where('currentOrganization.id', $organisation->id)
            ->where('currentOrganization.name', $organisation->name));
});

test('the organisation dashboard counts every project accessible to an owner', function () {
    $owner = User::factory()->create();
    $organisation = Organisation::factory()->create(['created_by' => $owner->id]);
    $organisation->members()->attach($owner, ['role' => OrganisationMember::RoleOwner]);
    Project::factory()->count(2)->create(['organisation_id' => $organisation->id]);

    $this->actingAs($owner)
        ->get(route('organisations.dashboard', $organisation))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('organizations/Dashboard')
            ->where('projectCount', 2));
});
