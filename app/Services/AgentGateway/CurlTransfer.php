<?php

namespace App\Services\AgentGateway;

use CurlHandle;
use CurlMultiHandle;

class CurlTransfer
{
    public const int Deadline = 90;

    private CurlHandle $handle;

    private CurlMultiHandle $multi;

    private int $responseStatus = 0;

    private string $mediaType = '';

    private bool $headersReady = false;

    private int $headerBytes = 0;

    private ?string $chunk = null;

    private bool $paused = false;

    private bool $done = false;

    private bool $closed = false;

    /**
     * @param  non-empty-string  $method
     * @param  list<string>  $headers
     */
    public function __construct(string $url, string $host, string $address, string $method, #[\SensitiveParameter] array $headers, #[\SensitiveParameter] string $body, int $timeout = self::Deadline)
    {
        $handle = curl_init($url);
        if ($handle === false) {
            throw new GatewayFailure('upstream_unavailable');
        }

        $this->handle = $handle;
        $this->multi = curl_multi_init();
        $address = str_contains($address, ':') ? '['.$address.']' : $address;

        $options = [
            CURLOPT_RESOLVE => [$host.':443:'.$address],
            CURLOPT_PROTOCOLS_STR => 'https',
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROXY => '',
            CURLOPT_PATH_AS_IS => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_LOW_SPEED_LIMIT => 1,
            CURLOPT_LOW_SPEED_TIME => 25,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_NOBODY => $method === 'HEAD',
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_HEADERFUNCTION => fn (CurlHandle $handle, string $line): int => $this->receiveHeader($line),
            CURLOPT_WRITEFUNCTION => fn (CurlHandle $handle, string $chunk): int => $this->receiveBody($chunk),
        ];

        if ($body !== '') {
            $options[CURLOPT_POSTFIELDS] = $body;
        }

        if (! curl_setopt_array($this->handle, $options) || curl_multi_add_handle($this->multi, $this->handle) !== CURLM_OK) {
            $this->close();
            throw new GatewayFailure('upstream_unavailable');
        }
    }

    /** @return array{int, string} */
    public function headers(): array
    {
        while (! $this->headersReady && ! $this->done) {
            $this->advance();
            if (! $this->headersReady && ! $this->done) {
                $this->wait();
            }
        }

        if (! $this->headersReady) {
            throw new GatewayFailure('upstream_unavailable');
        }

        return [$this->responseStatus, $this->mediaType];
    }

    public function read(): ?string
    {
        if ($this->paused && $this->chunk === null) {
            $this->paused = false;
            if (curl_pause($this->handle, CURLPAUSE_CONT) !== CURLE_OK) {
                throw new GatewayFailure('upstream_unavailable');
            }
        }

        while ($this->chunk === null && ! $this->done) {
            $this->advance();
            if ($this->chunk === null && ! $this->done) {
                $this->wait();
            }
        }

        $chunk = $this->chunk;
        $this->chunk = null;

        return $chunk;
    }

    public function close(): void
    {
        if (! $this->closed) {
            curl_multi_remove_handle($this->multi, $this->handle);
            $this->closed = true;
            unset($this->handle, $this->multi);
        }
    }

    private function receiveHeader(string $line): int
    {
        $this->headerBytes += strlen($line);
        if ($this->headerBytes > 32768) {
            return 0;
        }

        if ($this->headersReady) {
            return strlen($line);
        }

        if (preg_match('~\AHTTP/\S+ (\d{3})(?:\s|\z)~', $line, $parts)) {
            $this->responseStatus = (int) $parts[1];
            $this->mediaType = '';
        } elseif (stripos($line, 'content-type:') === 0) {
            $this->mediaType = strtolower(trim(explode(';', substr($line, strlen('content-type:')), 2)[0]));
        } elseif ($line === "\r\n" && ($this->responseStatus >= 200 || $this->responseStatus === 101)) {
            $this->headersReady = true;
        }

        return strlen($line);
    }

    private function receiveBody(string $chunk): int
    {
        if ($this->chunk !== null) {
            $this->paused = true;

            return CURL_WRITEFUNC_PAUSE;
        }

        $this->chunk = $chunk;

        return strlen($chunk);
    }

    private function advance(): void
    {
        if (curl_multi_exec($this->multi, $running) !== CURLM_OK) {
            throw new GatewayFailure('upstream_unavailable');
        }

        $info = curl_multi_info_read($this->multi);
        if ($info !== false) {
            $this->done = true;
            if ($info['result'] !== CURLE_OK) {
                throw $info['result'] === CURLE_OPERATION_TIMEDOUT
                    ? new GatewayFailure('upstream_timeout', 504)
                    : new GatewayFailure('upstream_unavailable');
            }
        }
    }

    private function wait(): void
    {
        if (connection_aborted()) {
            throw new GatewayFailure('client_disconnected', 499);
        }

        if (curl_multi_select($this->multi, 0.2) === -1) {
            usleep(10000);
        }
    }
}
