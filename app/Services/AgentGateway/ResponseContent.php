<?php

namespace App\Services\AgentGateway;

use Generator;
use JsonException;
use stdClass;

class ResponseContent
{
    private const int MaxJsonBytes = 8 * 1024 * 1024;

    private const int MaxEventBytes = 256 * 1024;

    private const int MaxStreamBytes = 16 * 1024 * 1024;

    public static function isJson(string $mediaType): bool
    {
        return $mediaType === 'application/json' || preg_match('~\Aapplication/[a-z0-9.+-]+\+json\z~', $mediaType) === 1;
    }

    public function json(CurlTransfer $transfer, #[\SensitiveParameter] string $credential): string
    {
        $body = '';
        while (($chunk = $transfer->read()) !== null) {
            $body .= $chunk;
            if (strlen($body) > self::MaxJsonBytes) {
                throw new GatewayFailure('response_too_large');
            }
        }

        $this->rejectEcho($body, $credential);

        try {
            $this->rejectJsonEcho(json_decode($body, false, 64, JSON_THROW_ON_ERROR), $credential);
        } catch (JsonException) {
            throw new GatewayFailure('invalid_upstream_response');
        }

        return $body;
    }

    /** @return Generator<int, string> */
    public function events(CurlTransfer $transfer, #[\SensitiveParameter] string $credential): Generator
    {
        $buffer = '';
        $bytes = 0;

        while (($chunk = $transfer->read()) !== null) {
            $bytes += strlen($chunk);
            if ($bytes > self::MaxStreamBytes) {
                throw new GatewayFailure('response_too_large');
            }
            $buffer .= $chunk;
            yield from $this->completeEvents($buffer, $credential);
        }

        yield from $this->completeEvents($buffer, $credential, true);
        if ($buffer !== '') {
            throw new GatewayFailure('invalid_upstream_response');
        }
    }

    /** @return Generator<int, string> */
    private function completeEvents(string &$buffer, #[\SensitiveParameter] string $credential, bool $finished = false): Generator
    {
        while (preg_match('/(?:\r\n|\r(?!\n)|\n){2}/', $buffer, $matches, PREG_OFFSET_CAPTURE)) {
            [$separator, $offset] = $matches[0];
            $length = $offset + strlen($separator);

            if (! $finished && $length === strlen($buffer) && str_ends_with($separator, "\r")) {
                break;
            }

            if ($length > self::MaxEventBytes) {
                throw new GatewayFailure('response_too_large');
            }

            $event = substr($buffer, 0, $length);
            $buffer = substr($buffer, $length);
            $this->validateEvent($event, $credential);

            yield $event;
        }

        if (strlen($buffer) > self::MaxEventBytes) {
            throw new GatewayFailure('response_too_large');
        }
    }

    private function validateEvent(string $event, #[\SensitiveParameter] string $credential): void
    {
        if (! mb_check_encoding($event, 'UTF-8')) {
            throw new GatewayFailure('invalid_upstream_response');
        }

        $this->rejectEcho($event, $credential);
        $data = [];

        foreach (preg_split('/\r\n|\r|\n/', $event) ?: [] as $line) {
            if (str_starts_with($line, 'data:')) {
                $value = substr($line, 5);
                $data[] = str_starts_with($value, ' ') ? substr($value, 1) : $value;
            }
        }

        if ($data !== []) {
            $payload = implode("\n", $data);
            $this->rejectEcho($payload, $credential);

            try {
                $this->rejectJsonEcho(json_decode($payload, false, 64, JSON_THROW_ON_ERROR), $credential);
            } catch (JsonException) {
                // SSE also supports plain text and provider terminal markers.
            }
        }
    }

    private function rejectEcho(string $value, #[\SensitiveParameter] string $credential): void
    {
        if (str_contains($value, $credential)) {
            throw new GatewayFailure('credential_echo_blocked');
        }
    }

    private function rejectJsonEcho(mixed $value, #[\SensitiveParameter] string $credential): void
    {
        if (is_string($value)) {
            $this->rejectEcho($value, $credential);
        } elseif (is_array($value) || $value instanceof stdClass) {
            foreach ((array) $value as $key => $nested) {
                $this->rejectEcho((string) $key, $credential);
                $this->rejectJsonEcho($nested, $credential);
            }
        }
    }
}
