<?php

test('renders the application branding without starter kit defaults', function () {
    $response = $this->withoutVite()->get(route('home'));

    $response
        ->assertOk()
        ->assertSee('StrongBox</title>', false)
        ->assertDontSee('<title>Laravel</title>', false)
        ->assertDontSee(' - Laravel</title>', false);

    expect(config('app.name'))->toBe('StrongBox');
});
