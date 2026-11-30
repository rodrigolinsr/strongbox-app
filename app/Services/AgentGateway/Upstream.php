<?php

namespace App\Services\AgentGateway;

use App\Models\AgentService;
use RuntimeException;
use Symfony\Component\HttpFoundation\HeaderBag;

class Upstream
{
    public function __construct(
        private Credentials $credentials,
        private Destination $destination,
        private CurlTransport $transport,
    ) {}

    /**
     * @param  non-empty-string  $method
     * @return array{CurlTransfer, string}
     */
    public function open(
        AgentService $service,
        string $organisation,
        string $path,
        string $method,
        HeaderBag $requestHeaders,
        #[\SensitiveParameter] string $body = '',
        int $timeout = CurlTransfer::Deadline,
    ): array {
        $base = Destination::baseUrl($service->origin);
        if ($base === null || $base['url'] !== $service->origin) {
            throw new GatewayFailure('destination_unavailable');
        }

        $host = $base['host'];
        $address = $this->destination->resolve($host);
        if ($address === null || ! Destination::publicAddress($address)) {
            throw new GatewayFailure('destination_unavailable');
        }

        $credential = $this->credential($service, $organisation);
        $headers = $this->outboundHeaders($requestHeaders, $service, $credential, $body !== '');

        return [
            $this->transport->open($base['url'].$path, $host, $address, $method, $headers, $body, $timeout),
            $credential,
        ];
    }

    private function credential(AgentService $service, string $organisation): string
    {
        $credential = $service->credential()->where('organisation_id', $organisation)->first();
        if ($credential === null) {
            throw new GatewayFailure('credential_unavailable', 503);
        }

        try {
            $value = $this->credentials->resolve($credential);
        } catch (RuntimeException) {
            throw new GatewayFailure('credential_unavailable', 503);
        }

        if ($value === null || strlen($value) > 4096 || ! preg_match('/\A[!-~]+\z/', $value)) {
            throw new GatewayFailure('credential_unavailable', 503);
        }

        return $value;
    }

    /** @return list<string> */
    private function outboundHeaders(HeaderBag $requestHeaders, AgentService $service, #[\SensitiveParameter] string $credential, bool $hasBody): array
    {
        $authHeader = $service->auth_type === 'header' ? $service->auth_header : 'authorization';
        if ($service->auth_type === 'header' && ($authHeader === null || ! Destination::allowedHeader($authHeader))) {
            throw new GatewayFailure('credential_unavailable', 503);
        }

        $headers = ['user-agent: StrongBox', 'expect:', 'accept-encoding: identity'];
        foreach (array_unique(['accept', ...$service->request_headers]) as $name) {
            if ($name === $authHeader || $name === 'x-api-key' || $name === 'content-type' || $name === 'user-agent' || ! Destination::allowedHeader($name)) {
                continue;
            }

            foreach ($requestHeaders->all($name) as $value) {
                if (strlen($value) > 4096 || preg_match('/[\x00-\x08\x0a-\x1f\x7f]/', $value)) {
                    throw new GatewayFailure('invalid_request', 400);
                }
                $headers[] = $name.': '.$value;
            }
        }

        if ($hasBody) {
            $headers[] = 'content-type: application/json';
        }

        $headers[] = $authHeader.': '.($service->auth_type === 'bearer' ? 'Bearer ' : '').$credential;

        return $headers;
    }
}
