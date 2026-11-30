<?php

namespace App\Logging;

use Illuminate\Log\Logger;
use Monolog\LogRecord;

class RedactSensitiveData
{
    /**
     * @var array<string>
     */
    private const SensitiveKeyFragments = [
        'authorization',
        'apikey',
        'clientsecret',
        'cookie',
        'password',
        'privatekey',
        'secret',
        'token',
    ];

    public function __invoke(Logger $logger): void
    {
        $logger->pushProcessor(fn (LogRecord $record): LogRecord => $record->with(
            context: $this->redact($record->context),
            extra: $this->redact($record->extra),
        ));
    }

    /**
     * @param  array<mixed>  $values
     * @return array<mixed>
     */
    private function redact(array $values): array
    {
        foreach ($values as $key => $value) {
            $normalizedKey = strtolower((string) preg_replace('/[^a-z]/', '', (string) $key));

            if (array_any(self::SensitiveKeyFragments, fn (string $fragment): bool => str_contains($normalizedKey, $fragment))) {
                $values[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $values[$key] = $this->redact($value);
            }
        }

        return $values;
    }
}
