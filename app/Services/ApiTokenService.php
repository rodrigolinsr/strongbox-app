<?php

namespace App\Services;

use App\Models\PersonalAccessToken;
use App\Models\ServiceToken;
use App\Models\User;
use Illuminate\Support\Str;

class ApiTokenService
{
    /**
     * @param  array<int, string>  $abilities
     * @return array{plain_text_token: string, token_prefix: string}
     */
    public function issuePersonal(User $user, string $name, array $abilities, ?\DateTimeInterface $expiresAt): array
    {
        return $this->issue(PersonalAccessToken::class, ['user_id' => $user->id, 'name' => $name, 'abilities' => $abilities, 'expires_at' => $expiresAt]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{plain_text_token: string, token_prefix: string}
     */
    public function issueService(array $attributes): array
    {
        return $this->issue(ServiceToken::class, $attributes);
    }

    /**
     * @param  class-string<PersonalAccessToken|ServiceToken>  $model
     * @param  array<string, mixed>  $attributes
     * @return array{plain_text_token: string, token_prefix: string}
     */
    private function issue(string $model, array $attributes): array
    {
        $plainTextToken = 'sbx_'.Str::random(64);
        $prefix = substr($plainTextToken, 0, 12);
        $model::create([...$attributes, 'token_prefix' => $prefix, 'token_hash' => hash('sha256', $plainTextToken)]);

        return ['plain_text_token' => $plainTextToken, 'token_prefix' => $prefix];
    }
}
