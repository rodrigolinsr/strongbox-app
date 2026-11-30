<?php

use App\Models\Environment;
use App\Models\Organisation;
use App\Models\Project;
use App\Models\Secret;
use App\Models\SecretVersion;
use App\Models\User;
use App\Services\SecretCipher;
use App\Services\SecretService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function encryptedSecret(): Secret
{
    $organisation = Organisation::factory()->create();
    $project = Project::factory()->create(['organisation_id' => $organisation->id]);

    return Secret::factory()->create(['environment_id' => Environment::factory()->create(['project_id' => $project->id])->id]);
}

test('cipher round trips and uses unique XChaCha nonces', function () {
    $cipher = app(SecretCipher::class);
    $secret = encryptedSecret();
    $first = $secret->versions()->create([...$cipher->encrypt($secret, 1, 'top-secret'), 'version' => 1]);
    $second = $secret->versions()->create([...$cipher->encrypt($secret, 2, 'top-secret'), 'version' => 2]);

    expect($cipher->decrypt($first))->toBe('top-secret')
        ->and($first->nonce)->not->toBe($second->nonce)
        ->and($first->algorithm)->toBe(SecretCipher::Algorithm);
});

test('cipher fails closed for tampering and changed associated data', function () {
    $cipher = app(SecretCipher::class);
    $secret = encryptedSecret();
    $version = $secret->versions()->create([...$cipher->encrypt($secret, 1, 'top-secret'), 'version' => 1]);
    $version->ciphertext = base64_encode('tampered');
    expect(fn () => $cipher->decrypt($version))->toThrow(RuntimeException::class);

    $valid = $secret->versions()->create([...$cipher->encrypt($secret, 2, 'top-secret'), 'version' => 2]);
    $valid->version = 3;
    expect(fn () => $cipher->decrypt($valid))->toThrow(RuntimeException::class);
});

test('secret serialization never exposes encrypted fields', function () {
    $version = SecretVersion::factory()->make(['ciphertext' => base64_encode('secret-value'), 'nonce' => base64_encode('nonce')]);
    expect($version->toArray())->not->toHaveKeys(['ciphertext', 'nonce']);
});

test('successive locked rotations create ordered versions', function () {
    $secret = encryptedSecret();
    $actor = User::factory()->create();
    $service = app(SecretService::class);

    $service->create($secret->environment, 'ROTATION_KEY', 'one', $actor);
    $rotatingSecret = Secret::where('key', 'ROTATION_KEY')->firstOrFail();
    $service->update($rotatingSecret, 'two', $actor);
    $service->update($rotatingSecret, 'three', $actor);

    expect($rotatingSecret->fresh()->current_version)->toBe(3)
        ->and($rotatingSecret->versions()->pluck('version')->all())->toBe([1, 2, 3]);
});
