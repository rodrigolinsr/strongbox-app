<?php

namespace App\Services;

use App\Models\Environment;
use App\Models\Secret;
use App\Models\SecretVersion;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class SecretService
{
    public function __construct(private SecretCipher $cipher) {}

    public function create(Environment $environment, string $key, string $value, ?Model $actor, ?string $description = null, ?string $changeNote = null): Secret
    {
        return DB::transaction(function () use ($environment, $key, $value, $actor, $description, $changeNote): Secret {
            $environment = Environment::query()->lockForUpdate()->findOrFail($environment->id);
            $secret = $environment->secrets()->create(['key' => $key, 'description' => $description, 'current_version' => 1, 'created_by' => $actor instanceof User ? $actor->id : null, 'updated_by' => $actor instanceof User ? $actor->id : null]);
            $this->storeVersion($secret, 1, $value, $actor, $changeNote);

            return $secret;
        });
    }

    public function update(Secret $secret, ?string $value, ?Model $actor, ?string $description = null, ?string $changeNote = null, bool $updateDescription = false): Secret
    {
        return DB::transaction(function () use ($secret, $value, $actor, $description, $changeNote, $updateDescription): Secret {
            $secret = Secret::query()->with('environment.project')->lockForUpdate()->findOrFail($secret->id);
            $attributes = ['updated_by' => $actor instanceof User ? $actor->id : null];
            if ($updateDescription) {
                $attributes['description'] = $description;
            }
            if ($value !== null) {
                $version = $secret->current_version + 1;
                $this->storeVersion($secret, $version, $value, $actor, $changeNote);
                $attributes['current_version'] = $version;
            }
            $secret->update($attributes);

            return $secret;
        });
    }

    public function reveal(Secret $secret): string
    {
        return $this->cipher->decrypt($secret->version($secret->current_version));
    }

    private function storeVersion(Secret $secret, int $version, string $value, ?Model $actor, ?string $changeNote): SecretVersion
    {
        return $secret->versions()->create([...$this->cipher->encrypt($secret, $version, $value), 'version' => $version, 'created_by' => $actor instanceof User ? $actor->id : null, 'actor_type' => $actor ? $actor::class : null, 'actor_id' => $actor?->getKey(), 'change_note' => $changeNote]);
    }
}
