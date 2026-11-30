<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class DotenvService
{
    /** @return array<string, string> */
    public function parse(string $contents): array
    {
        if (strlen($contents) > 1024 * 1024 || ! mb_check_encoding($contents, 'UTF-8')) {
            throw ValidationException::withMessages(['contents' => 'The import is invalid.']);
        }

        $values = [];
        $lines = preg_split('/\R/', $contents) ?: [];
        for ($index = 0; $index < count($lines); $index++) {
            $line = trim($lines[$index]);
            if (str_starts_with($line, 'export ')) {
                $line = substr($line, 7);
            }
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (! preg_match('/^([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*)$/', $line, $matches)) {
                throw ValidationException::withMessages(['contents' => 'The import is invalid.']);
            }
            $value = $matches[2];
            if (($value[0] ?? '') === '"') {
                while (! preg_match('/"$/', $value) && ++$index < count($lines)) {
                    $value .= "\n".$lines[$index];
                }
                if (! preg_match('/^"(.*)"$/s', $value, $quoted)) {
                    throw ValidationException::withMessages(['contents' => 'The import is invalid.']);
                }
                $value = stripcslashes($quoted[1]);
            } elseif (($value[0] ?? '') === "'") {
                if (! preg_match("/^'(.*)'$/s", $value, $quoted)) {
                    throw ValidationException::withMessages(['contents' => 'The import is invalid.']);
                }
                $value = $quoted[1];
            } else {
                $value = preg_replace('/\s+#.*$/', '', $value) ?? $value;
            }
            if (strlen($value) > 65536) {
                throw ValidationException::withMessages(['contents' => 'The import is invalid.']);
            }
            $values[$matches[1]] = $value;
        }

        return $values;
    }

    /** @param array<string, string> $values */
    public function dotenv(array $values): string
    {
        return collect($values)->map(fn (string $value, string $key): string => $key.'="'.addcslashes($value, "\\\"\n\r\t").'"')->implode("\n")."\n";
    }
}
