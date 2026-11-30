<?php

namespace App\Services\AgentGateway;

use App\Models\AgentCredential;
use App\Services\SecretCipher;
use App\Services\SecretService;

class Credentials
{
    public function __construct(private SecretCipher $cipher, private SecretService $secrets) {}

    public function store(AgentCredential $credential, #[\SensitiveParameter] string $value): void
    {
        $credential->id ??= $credential->newUniqueId();
        $credential->fill($this->cipher->seal($this->context($credential), $value));
    }

    public function resolve(AgentCredential $credential): ?string
    {
        if (! $credential->available()) {
            return null;
        }

        if ($credential->source === 'project') {
            $secret = $credential->secret()->with('environment.project')->first();

            return $secret?->environment->project->organisation_id === $credential->organisation_id
                ? $this->secrets->reveal($secret)
                : null;
        }

        return $this->cipher->open(
            $this->context($credential), $credential->ciphertext, $credential->nonce,
            $credential->algorithm, $credential->key_version,
        );
    }

    private function context(AgentCredential $credential): string
    {
        return "agent-credential|{$credential->organisation_id}|{$credential->id}";
    }
}
