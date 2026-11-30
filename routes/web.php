<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\EnvironmentController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\OrganisationAgentController;
use App\Http\Controllers\OrganisationController;
use App\Http\Controllers\OrganisationInvitationController;
use App\Http\Controllers\OrganisationMemberController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectMemberController;
use App\Http\Controllers\ProjectServiceTokenController;
use App\Http\Controllers\SecretController;
use Illuminate\Support\Facades\Route;

Route::get('/', InstallController::class)->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        $organisation = request()->user()->organisations()->first();

        return $organisation === null ? inertia('Dashboard') : to_route('organisations.dashboard', $organisation);
    })->name('dashboard');
    Route::get('organisations/{organisation}', [OrganisationController::class, 'dashboard'])->name('organisations.dashboard');
    Route::get('organisations/{organisation}/settings', [OrganisationController::class, 'settings'])->name('organisations.settings');
    Route::patch('organisations/{organisation}/settings', [OrganisationController::class, 'update'])->name('organisations.update');
    Route::delete('organisations/{organisation}', [OrganisationController::class, 'destroy'])->name('organisations.destroy');
    Route::get('organisations/{organisation}/members', [OrganisationController::class, 'members'])->name('organisations.members.index');
    Route::get('organisations/{organisation}/audit-log', [AuditLogController::class, 'organisation'])->name('organisations.audit-log.index');
    Route::post('organisations/{organisation}/switch', [OrganisationController::class, 'switch'])->name('organisations.switch');

    Route::prefix('organisations/{organisation}')->scopeBindings()->group(function () {
        Route::prefix('agents')->name('organisations.agents.')->controller(OrganisationAgentController::class)->group(function (): void {
            Route::get('/{section?}', 'index')->whereIn('section', ['agents', 'services', 'credentials', 'logs'])->name('index');
            Route::post('/', 'storeAgent')->name('store');
            Route::patch('/{agent}', 'updateAgent')->name('update');
            Route::put('/{agent}/grants/{agentService}', 'updateGrant')->withoutScopedBindings()->name('grants.update');
            Route::post('/{agent}/tokens', 'storeToken')->middleware('throttle:sensitive-api')->name('tokens.store');
            Route::delete('/{agent}/tokens/{token}', 'revokeToken')->name('tokens.destroy');
            Route::post('/services', 'storeService')->name('services.store');
            Route::post('/services/test', 'testService')->middleware('throttle:sensitive-api')->name('services.test');
            Route::patch('/services/{agentService}', 'updateService')->name('services.update');
            Route::delete('/services/{agentService}', 'destroyService')->name('services.destroy');
            Route::post('/credentials', 'storeCredential')->name('credentials.store');
            Route::patch('/credentials/{agentCredential}', 'updateCredential')->name('credentials.update');
            Route::delete('/credentials/{agentCredential}', 'destroyCredential')->name('credentials.destroy');
        });

        Route::get('projects', [ProjectController::class, 'index'])->name('organisations.projects.index');
        Route::get('projects/create', [ProjectController::class, 'create'])->name('organisations.projects.create');
        Route::post('projects', [ProjectController::class, 'store'])->name('organisations.projects.store');
        Route::get('projects/{project}', [ProjectController::class, 'show'])->name('organisations.projects.show');
        Route::get('projects/{project}/settings', [ProjectController::class, 'settings'])->name('organisations.projects.settings');
        Route::patch('projects/{project}/settings', [ProjectController::class, 'update'])->name('organisations.projects.update');
        Route::delete('projects/{project}', [ProjectController::class, 'destroy'])->name('organisations.projects.destroy');
        Route::get('projects/{project}/members', [ProjectMemberController::class, 'index'])->name('organisations.projects.members.index');
        Route::get('projects/{project}/audit-log', [AuditLogController::class, 'project'])->name('organisations.projects.audit-log.index');
        Route::get('projects/{project}/service-tokens', [ProjectServiceTokenController::class, 'index'])->name('organisations.projects.service-tokens.index');
        Route::post('projects/{project}/service-tokens', [ProjectServiceTokenController::class, 'store'])->middleware('throttle:sensitive-api')->name('organisations.projects.service-tokens.store');
        Route::delete('projects/{project}/service-tokens/{serviceToken}', [ProjectServiceTokenController::class, 'destroy'])->name('organisations.projects.service-tokens.destroy');
        Route::post('projects/{project}/members', [ProjectMemberController::class, 'store'])->name('organisations.projects.members.store');
        Route::patch('projects/{project}/members/{member}', [ProjectMemberController::class, 'update'])->name('organisations.projects.members.update');
        Route::delete('projects/{project}/members/{member}', [ProjectMemberController::class, 'destroy'])->name('organisations.projects.members.destroy');
        Route::get('projects/{project}/environments', [EnvironmentController::class, 'index'])->name('organisations.projects.environments.index');
        Route::post('projects/{project}/environments', [EnvironmentController::class, 'store'])->name('organisations.projects.environments.store');
        Route::delete('projects/{project}/environments/{environment}', [EnvironmentController::class, 'destroy'])->name('organisations.projects.environments.destroy');
        Route::prefix('projects/{project}/environments/{environment}')->group(function (): void {
            Route::get('secrets', [SecretController::class, 'index'])->name('organisations.projects.environments.secrets.index');
            Route::post('secrets', [SecretController::class, 'store'])->name('organisations.projects.environments.secrets.store');
            Route::delete('secrets', [SecretController::class, 'destroyMany'])->name('organisations.projects.environments.secrets.destroy-many');
            Route::patch('secrets/{secret}', [SecretController::class, 'update'])->name('organisations.projects.environments.secrets.update');
            Route::delete('secrets/{secret}', [SecretController::class, 'destroy'])->name('organisations.projects.environments.secrets.destroy');
            Route::post('secrets/{secret}/reveal', [SecretController::class, 'reveal'])->name('organisations.projects.environments.secrets.reveal');
            Route::post('secrets/{secret}/copy-event', [SecretController::class, 'copy'])->name('organisations.projects.environments.secrets.copy');
            Route::get('secrets/{secret}/history', [SecretController::class, 'versions'])->name('organisations.projects.environments.secrets.versions');
            Route::post('secrets/import', [SecretController::class, 'import'])->name('organisations.projects.environments.secrets.import');
            Route::get('secrets/export', [SecretController::class, 'export'])->name('organisations.projects.environments.secrets.export');
        });
    });

    Route::post('organisations/{organisation}/invitations', [OrganisationInvitationController::class, 'store'])->name('organisations.invitations.store');
    Route::delete('organisations/{organisation}/invitations/{invitation}', [OrganisationInvitationController::class, 'destroy'])->name('organisations.invitations.destroy');
    Route::patch('organisations/{organisation}/members/{user}', [OrganisationMemberController::class, 'update'])->name('organisations.members.update');
    Route::delete('organisations/{organisation}/members/{user}', [OrganisationMemberController::class, 'destroy'])->name('organisations.members.destroy');
});

Route::get('organisation-invitations/{token}', [OrganisationInvitationController::class, 'show'])->middleware('throttle:invitation-accept')->name('organisation-invitations.show');
Route::post('organisation-invitations/accept', [OrganisationInvitationController::class, 'accept'])->middleware('throttle:invitation-accept')->name('organisation-invitations.accept');

require __DIR__.'/settings.php';
