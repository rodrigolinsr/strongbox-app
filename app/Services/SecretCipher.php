<?php

namespace App\Services;

use App\Models\Secret;
use App\Models\SecretVersion;
use RuntimeException;

class SecretCipher
{
    public const Algorithm = 'xchacha20poly1305_ietf';

    /** @return array{ciphertext: string, nonce: string, algorithm: string, key_version: int} */
    public function encrypt(Secret $secret, int $version, #[\SensitiveParameter] string $plaintext): array
    {
        return $this->seal($this->aad($secret, $version), $plaintext);
    }

    public function decrypt(SecretVersion $version): string
    {
        return $this->open($this->aad($version->secret, $version->version), $version->ciphertext, $version->nonce, $version->algorithm, $version->key_version);
    }

    /** @return array{ciphertext: string, nonce: string, algorithm: string, key_version: int} */
    public function seal(string $context, #[\SensitiveParameter] string $plaintext): array
    {
        $nonce = random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $keyVersion = config('strongbox.key_version');

        return [
            'ciphertext' => base64_encode(sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($plaintext, $context, $nonce, $this->key($keyVersion))),
            'nonce' => base64_encode($nonce),
            'algorithm' => self::Algorithm,
            'key_version' => $keyVersion,
        ];
    }

    public function open(string $context, string $ciphertext, string $nonce, string $algorithm, int $keyVersion): string
    {
        if ($algorithm !== self::Algorithm) {
            throw new RuntimeException('Unsupported secret encryption metadata.');
        }

        $ciphertext = base64_decode($ciphertext, true);
        $nonce = base64_decode($nonce, true);

        if ($ciphertext === false || $nonce === false || strlen($nonce) !== SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES) {
            throw new RuntimeException('Invalid secret ciphertext encoding.');
        }

        $plaintext = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt($ciphertext, $context, $nonce, $this->key($keyVersion));

        if ($plaintext === false) {
            throw new RuntimeException('Secret ciphertext authentication failed.');
        }

        return $plaintext;
    }

    private function aad(Secret $secret, int $version): string
    {
        $environment = $secret->environment;
        $project = $environment->project;

        return implode('|', [$project->organisation_id, $project->id, $environment->id, $secret->id, $version]);
    }

    private function key(int $version): string
    {
        $keys = config('strongbox.master_keys');
        $key = is_array($keys) && $keys !== [] ? ($keys[$version] ?? null) : ($version === config('strongbox.key_version') ? config('strongbox.master_key') : null);
        $decodedKey = is_string($key) ? base64_decode($key, true) : false;

        if (! is_string($decodedKey) || strlen($decodedKey) !== SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES) {
            throw new RuntimeException('Invalid StrongBox master key.');
        }

        return $decodedKey;
    }
}
