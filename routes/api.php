<?php

use App\Http\Controllers\Api\V1\AgentGatewayController;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Controllers\Api\V1\SecretController;
use App\Http\Middleware\ApiResponseSecurity;
use App\Http\Middleware\AuthenticateApiToken;
use App\Services\AgentGateway\Destination;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

Route::get('openapi.json', fn () => response()->json(json_decode(File::get(base_path('docs/openapi.json')), true, flags: JSON_THROW_ON_ERROR)))->name('api.openapi');

Route::prefix('v1/agent-gateway/{organisation}/{service}')
    ->where(['service' => '[a-z0-9-]{1,64}'])
    ->middleware([ApiResponseSecurity::class, 'throttle:180,1'])
    ->group(function (): void {
        Route::match(Destination::Methods, '/', AgentGatewayController::class)->whereUlid('organisation')->name('agent-gateway');
        Route::match(Destination::Methods, '/{path}', AgentGatewayController::class)->whereUlid('organisation')->where('path', '.+')->name('agent-gateway-request');
    });

Route::prefix('v1')->middleware([ApiResponseSecurity::class, AuthenticateApiToken::class, 'throttle:api'])->scopeBindings()->group(function (): void {
    Route::post('auth/tokens', [ApiController::class, 'createPersonal'])->middleware('throttle:sensitive-api');
    Route::delete('auth/tokens/{token}', [ApiController::class, 'revokePersonal']);
    Route::get('organisations', [ApiController::class, 'organisations']);
    Route::get('organisations/{organisation}/projects', [ApiController::class, 'projects']);
    Route::get('projects/{project}', [ApiController::class, 'project']);
    Route::get('projects/{project}/environments', [ApiController::class, 'environments']);
    Route::get('projects/{project}/service-tokens', [ApiController::class, 'serviceTokens']);
    Route::post('projects/{project}/service-tokens', [ApiController::class, 'createService'])->middleware('throttle:sensitive-api');
    Route::delete('projects/{project}/service-tokens/{token}', [ApiController::class, 'revokeService']);
    Route::get('environments/{environment}/secrets', [ApiController::class, 'secrets']);
    Route::post('environments/{environment}/secrets', [ApiController::class, 'store']);
    Route::get('environments/{environment}/secrets/{key}', [ApiController::class, 'get'])->middleware('throttle:sensitive-api');
    Route::put('environments/{environment}/secrets/{key}', [ApiController::class, 'update']);
    Route::delete('environments/{environment}/secrets/{key}', [ApiController::class, 'destroy']);
    Route::post('environments/{environment}/secrets/{key}/reveal', [ApiController::class, 'get'])->middleware('throttle:sensitive-api');
    Route::post('environments/{environment}/secrets/{key}/copy-event', [ApiController::class, 'copy']);
    Route::get('environments/{environment}/secrets/{key}/versions', [ApiController::class, 'versions']);
    Route::post('environments/{environment}/import/preview', [ApiController::class, 'preview']);
    Route::post('environments/{environment}/import', [ApiController::class, 'import']);
    Route::get('environments/{environment}/export', [ApiController::class, 'export'])->middleware('throttle:sensitive-api');
});

Route::prefix('v1')->middleware(['auth', 'throttle:api'])->scopeBindings()->group(function (): void {
    Route::prefix('organisations/{organisation}/projects/{project}/environments/{environment}')->group(function (): void {
        Route::get('secrets', [SecretController::class, 'index']);
        Route::post('secrets', [SecretController::class, 'store']);
        Route::patch('secrets/{secret}', [SecretController::class, 'update']);
        Route::delete('secrets/{secret}', [SecretController::class, 'destroy']);
        Route::post('secrets/{secret}/reveal', [SecretController::class, 'reveal'])->middleware('throttle:sensitive-api');
        Route::get('secrets/{secret}/versions', [SecretController::class, 'versions']);
    });
});
