<?php

use App\Http\Controllers\Settings\ApiTokenController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\TwoFactorAuthenticationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('settings', fn () => redirect('/settings/profile'));

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->name('security.edit');
    Route::get('settings/security/two-factor', [TwoFactorAuthenticationController::class, 'show'])
        ->middleware('password.confirm')
        ->name('security.two-factor.setup');
    Route::post('settings/security/two-factor/reset', [TwoFactorAuthenticationController::class, 'reset'])
        ->middleware(['password.confirm', 'throttle:6,1'])
        ->name('security.two-factor.reset');
    Route::get('settings/security/two-factor/recovery-codes', [TwoFactorAuthenticationController::class, 'recoveryCodes'])
        ->middleware('password.confirm')
        ->name('security.two-factor.recovery-codes');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');
    Route::delete('settings/security/sessions', [SecurityController::class, 'destroyOtherSessions'])
        ->middleware('throttle:6,1')
        ->name('security.sessions.destroy-other');
    Route::delete('settings/security/sessions/{session}', [SecurityController::class, 'destroySession'])
        ->name('security.sessions.destroy');

    Route::inertia('settings/appearance', 'settings/Appearance')->name('appearance.edit');
    Route::get('settings/api-tokens', [ApiTokenController::class, 'index'])->name('api-tokens.index');
    Route::post('settings/api-tokens', [ApiTokenController::class, 'store'])->middleware('throttle:sensitive-api')->name('api-tokens.store');
    Route::delete('settings/api-tokens/{token}', [ApiTokenController::class, 'destroy'])->name('api-tokens.destroy');
});
