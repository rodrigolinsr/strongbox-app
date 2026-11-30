<?php

test('the OpenAPI specification is publicly available and describes every API route', function () {
    $response = $this->get('/api/openapi.json')->assertSuccessful()->assertHeader('Content-Type', 'application/json');
    $spec = json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR);

    expect($spec['openapi'])->toStartWith('3.1.')
        ->and($spec['components']['securitySchemes']['bearerAuth']['scheme'])->toBe('bearer');

    foreach (app('router')->getRoutes() as $route) {
        if (! str_starts_with($route->uri(), 'api/v1/')) {
            continue;
        }

        $path = '/'.substr($route->uri(), strlen('api/v1/'));
        foreach (array_diff($route->methods(), ['HEAD']) as $method) {
            expect($spec['paths'][$path][strtolower($method)] ?? null)->not->toBeNull("Missing {$method} {$path}");
        }
    }
});
