<?php

namespace App\Services\AgentGateway;

use Illuminate\Http\Request;

class Destination
{
    public const array Methods = ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE'];

    /** @return array{host: string, url: string}|null */
    public static function baseUrl(string $value): ?array
    {
        if (! preg_match('~\Ahttps://([a-z0-9.-]+)(?::443)?(/.*)?\z~i', $value, $parts)) {
            return null;
        }

        $host = strtolower($parts[1]);
        $path = $parts[2] ?? '/';

        if (strlen($host) > 253
            || ! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || ! preg_match('/\.[a-z][a-z0-9-]*\z/', $host)
            || ! self::path($path)) {
            return null;
        }

        return ['host' => $host, 'url' => 'https://'.$host.rtrim($path, '/')];
    }

    public static function path(string $value): bool
    {
        return strlen($value) <= 2048
            && preg_match('~\A/[a-zA-Z0-9._/@\~-]*\z~D', $value) === 1
            && ! str_contains($value, '//')
            && ! preg_match('~(?:\A|/)\.{1,2}(?:/|\z)~', $value);
    }

    public static function requestPath(Request $request, string $organisation, string $service): ?string
    {
        $prefix = $request->getBaseUrl()."/api/v1/agent-gateway/{$organisation}/{$service}";
        $rawPath = explode('?', $request->getRequestUri(), 2)[0];

        if ($rawPath === $prefix) {
            return '/';
        }

        $path = substr($rawPath, strlen($prefix));

        return str_starts_with($rawPath, $prefix.'/') && self::path($path) ? $path : null;
    }

    public static function allowedHeader(string $header): bool
    {
        return preg_match('/\A[a-z][a-z0-9-]{0,63}\z/', $header) === 1
            && ! in_array($header, [
                'authorization', 'proxy-authorization', 'host', 'cookie', 'set-cookie', 'connection',
                'content-encoding', 'content-length', 'transfer-encoding', 'keep-alive', 'te',
                'trailer', 'upgrade', 'expect', 'forwarded', 'via', 'accept-encoding', 'proxy-connection',
                'x-http-method', 'x-http-method-override', 'x-method-override', 'x-original-url',
                'x-rewrite-url', 'x-original-uri', 'x-forwarded-uri', 'x-request-id',
            ], true)
            && ! str_starts_with($header, 'x-forwarded-')
            && ! str_starts_with($header, 'proxy-')
            && ! str_starts_with($header, 'sec-');
    }

    /**
     * @param  list<array{method: string, path: string}>  $rules
     */
    public static function matchedRule(array $rules, string $method, string $path): ?string
    {
        foreach ($rules as $rule) {
            if ($rule['method'] === $method && ($rule['path'] === $path
                || (str_ends_with($rule['path'], '/*') && str_starts_with($path, substr($rule['path'], 0, -1))))) {
                return $rule['path'];
            }
        }

        return null;
    }

    /**
     * @param  list<array{method: string, path: string}>  $current
     * @param  list<array{method: string, path: string}>  $replacement
     */
    public static function expandsRules(array $current, array $replacement): bool
    {
        return array_any($replacement, fn (array $rule): bool => self::matchedRule($current, $rule['method'], $rule['path']) === null);
    }

    public static function publicAddress(string $address): bool
    {
        if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)) {
            return false;
        }

        $packed = inet_pton($address);

        return $packed !== false && (strlen($packed) === 4
            ? ord($packed[0]) < 224 && ! str_starts_with($packed, "\xC0\x00\x00")
            : (ord($packed[0]) & 0xE0) === 0x20 && ! str_starts_with($packed, "\x20\x02") && ! str_starts_with($packed, "\x20\x01\x00\x00"));
    }

    public function resolve(string $host): ?string
    {
        $records = @dns_get_record($host.'.', DNS_A | DNS_AAAA);

        if ($records === false || $records === []) {
            return null;
        }

        $addresses = [];
        foreach ($records as $record) {
            $address = $record['ip'] ?? $record['ipv6'] ?? null;
            if ($address === null) {
                continue;
            }
            if (! self::publicAddress($address)) {
                return null;
            }
            $addresses[] = $address;
        }

        return $addresses[0] ?? null;
    }
}
