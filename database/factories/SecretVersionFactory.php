<?php

namespace Database\Factories;

use App\Models\Secret;
use App\Models\SecretVersion;
use App\Services\SecretCipher;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SecretVersion> */
class SecretVersionFactory extends Factory
{
    public function definition(): array
    {
        return ['secret_id' => Secret::factory(), 'version' => 1, 'ciphertext' => base64_encode('ciphertext'), 'nonce' => base64_encode(random_bytes(24)), 'algorithm' => SecretCipher::Algorithm, 'key_version' => 1];
    }
}
