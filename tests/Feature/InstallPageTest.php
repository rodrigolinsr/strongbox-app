<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the installation guidance is shown only before the first user exists', function () {
    $this->withoutVite()->get(route('home'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page->component('Install'));

    User::factory()->create();

    $this->withoutVite()->get(route('home'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page->component('Welcome'));
});
