<?php

namespace App\Services\AgentGateway;

class CurlTransport
{
    /**
     * @param  non-empty-string  $method
     * @param  list<string>  $headers
     */
    public function open(string $url, string $host, string $address, string $method, #[\SensitiveParameter] array $headers, #[\SensitiveParameter] string $body, int $timeout = CurlTransfer::Deadline): CurlTransfer
    {
        return new CurlTransfer($url, $host, $address, $method, $headers, $body, $timeout);
    }
}
