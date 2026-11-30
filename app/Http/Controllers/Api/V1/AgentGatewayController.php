<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AgentRequestLog;
use App\Models\AgentToken;
use App\Services\AgentGateway\CurlTransfer;
use App\Services\AgentGateway\Destination;
use App\Services\AgentGateway\GatewayFailure;
use App\Services\AgentGateway\ResponseContent;
use App\Services\AgentGateway\Upstream;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AgentGatewayController extends Controller
{
    private const int MaxRequestBytes = 2 * 1024 * 1024;

    public function __construct(
        private Upstream $upstream,
        private ResponseContent $content,
    ) {}

    public function __invoke(Request $request, string $organisation, string $service, ?string $path = null): Response
    {
        $requestId = $request->attributes->get('request_id');
        $token = $this->authenticate($request, $organisation);

        if ($token === null) {
            return $this->error($requestId, new GatewayFailure('unauthenticated', 401));
        }

        $start = hrtime(true);
        $agent = $token->agent;
        $organisation = $agent->organisation;
        $method = $request->getRealMethod();
        $configuredService = $organisation->agentServices()->where('slug', $service)->first();
        $log = $organisation->agentRequestLogs()->make([
            'agent_id' => $agent->id,
            'agent_service_id' => $configuredService?->id,
            'agent_name' => $agent->name,
            'service_name' => $configuredService?->name,
            'method' => in_array($method, Destination::Methods, true) ? $method : 'OTHER',
            'outcome' => 'pending',
        ]);
        $log->id = $requestId;
        $log->save();

        $transfer = null;
        $slot = null;
        $streaming = false;

        try {
            if ($agent->disabled_at !== null) {
                throw new GatewayFailure('forbidden', 403);
            }

            if (RateLimiter::tooManyAttempts('agent-gateway:'.$agent->id, 60)) {
                throw new GatewayFailure('rate_limited', 429);
            }

            RateLimiter::hit('agent-gateway:'.$agent->id);

            $relativePath = Destination::requestPath($request, $organisation->id, $service);
            if ($relativePath === null || $method === '' || $method !== $request->getMethod()) {
                throw new GatewayFailure('invalid_path', 400);
            }

            // Read the service and its current grant in the same query as the configuration.
            $configuredService = $agent->services()->where('agent_services.organisation_id', $organisation->id)
                ->where('slug', $service)->first();
            $rule = $configuredService ? Destination::matchedRule($configuredService->rules, $method, $relativePath) : null;
            if ($rule === null || $configuredService === null) {
                throw new GatewayFailure('forbidden', 403);
            }

            $log->update(['matched_rule' => $rule]);
            [$query, $body] = $this->requestContent($request, $method);
            $slot = $this->acquireSlot($agent->id);
            [$transfer, $credential] = $this->upstream->open(
                $configuredService, $organisation->id, $relativePath.$query, $method, $request->headers, $body,
            );
            [$status, $mediaType] = $transfer->headers();

            if ($status >= 400 && $status <= 599) {
                throw new GatewayFailure('upstream_error', $status);
            }

            if ($status < 200 || $status > 299) {
                throw new GatewayFailure('invalid_upstream_response');
            }

            if ($method === 'HEAD' || in_array($status, [204, 205], true)) {
                $response = response('', $status);
            } elseif ($mediaType === 'text/event-stream') {
                $response = $this->stream($transfer, $slot, $log, $start, $status, $credential);
                $streaming = true;

                return $response;
            } elseif (ResponseContent::isJson($mediaType)) {
                $response = response($this->content->json($transfer, $credential), $status, ['Content-Type' => 'application/json']);
            } else {
                throw new GatewayFailure('invalid_upstream_response');
            }

            $this->complete($log, $start, 'success', $status);

            return $response;
        } catch (GatewayFailure $failure) {
            $this->complete($log, $start, $failure->outcome, $failure->status);

            return $this->error($requestId, $failure);
        } catch (Throwable $failure) {
            $this->reportUnexpectedFailure($log, $failure);
            $this->complete($log, $start, 'gateway_error', 500);

            return $this->error($requestId, new GatewayFailure('gateway_error', 500));
        } finally {
            if (! $streaming) {
                $transfer?->close();
                $slot?->release();
            }
        }
    }

    private function authenticate(Request $request, string $organisation): ?AgentToken
    {
        $authorization = $request->headers->all('Authorization');
        $key = $request->headers->all('X-API-Key');

        if (count($authorization) + count($key) !== 1 || ($authorization && ! str_starts_with(strtolower($authorization[0]), 'bearer '))) {
            return null;
        }

        $value = $key[0] ?? substr($authorization[0], 7);
        if (! preg_match('/\A'.AgentToken::Prefix.'[a-zA-Z0-9]{64}\z/', $value)) {
            return null;
        }

        return AgentToken::query()->with('agent.organisation')
            ->where('token_hash', hash('sha256', $value))->whereNull('revoked_at')->where('expires_at', '>', now())
            ->whereHas('agent', fn ($query) => $query->where('organisation_id', $organisation))
            ->first();
    }

    /** @return array{string, string} */
    private function requestContent(Request $request, string $method): array
    {
        $query = explode('?', $request->getRequestUri(), 2)[1] ?? '';
        if (strlen($query) > 8192 || preg_match('/[\x00-\x20\x7f#]/', $query)) {
            throw new GatewayFailure('invalid_request', 400);
        }

        if ((int) $request->headers->get('Content-Length') > self::MaxRequestBytes) {
            throw new GatewayFailure('request_too_large', 413);
        }

        $input = $request->getContent(true);
        $body = stream_get_contents($input, self::MaxRequestBytes + 1);
        fclose($input);
        if ($body === false || strlen($body) > self::MaxRequestBytes) {
            throw new GatewayFailure('request_too_large', 413);
        }

        if ($body !== '' && (in_array($method, ['GET', 'HEAD'], true) || $request->headers->has('Content-Encoding')
            || strtolower(trim(explode(';', $request->headers->get('Content-Type', ''), 2)[0])) !== 'application/json'
            || ! json_validate($body, 64))) {
            throw new GatewayFailure('invalid_request', 400);
        }

        return [$query === '' ? '' : '?'.$query, $body];
    }

    private function acquireSlot(string $agent): Lock
    {
        foreach ([1, 2] as $slot) {
            $lock = Cache::lock("agent-gateway:{$agent}:{$slot}", CurlTransfer::Deadline + 60);

            if ($lock->get()) {
                return $lock;
            }
        }

        throw new GatewayFailure('concurrency_limited', 429);
    }

    private function stream(CurlTransfer $transfer, Lock $slot, AgentRequestLog $log, int $start, int $status, #[\SensitiveParameter] string $credential): Response
    {
        return response()->stream(function () use ($transfer, $slot, $log, $start, $status, $credential): void {
            $previous = ignore_user_abort(true);
            $outcome = 'success';

            try {
                foreach ($this->content->events($transfer, $credential) as $event) {
                    echo $event;
                    if (PHP_SAPI !== 'cli' && ob_get_level() > 0 && (ob_get_status()['flags'] & PHP_OUTPUT_HANDLER_FLUSHABLE)) {
                        ob_flush();
                    }
                    flush();
                    if (connection_aborted()) {
                        throw new GatewayFailure('client_disconnected', 499);
                    }
                }
            } catch (GatewayFailure $failure) {
                $outcome = $failure->outcome;
            } catch (Throwable $failure) {
                $outcome = 'gateway_error';
                $this->reportUnexpectedFailure($log, $failure);
            } finally {
                try {
                    $transfer->close();
                    $slot->release();
                    $this->complete($log, $start, $outcome, $status);
                } finally {
                    ignore_user_abort((bool) $previous);
                }
            }
        }, $status, ['Content-Type' => 'text/event-stream', 'X-Accel-Buffering' => 'no']);
    }

    private function complete(AgentRequestLog $log, int $start, string $outcome, int $status): void
    {
        $log->update(['outcome' => $outcome, 'status' => $status, 'latency_ms' => (int) ((hrtime(true) - $start) / 1_000_000)]);
    }

    private function reportUnexpectedFailure(AgentRequestLog $log, Throwable $failure): void
    {
        Log::error('Agent gateway request failed.', ['request_id' => $log->id, 'exception_type' => $failure::class]);
    }

    private function error(string $requestId, GatewayFailure $failure): JsonResponse
    {
        $message = match ($failure->outcome) {
            'unauthenticated' => 'A valid StrongBox agent token is required.',
            'forbidden' => 'This agent cannot make this request.',
            'invalid_path', 'invalid_request' => 'The gateway request is invalid.',
            'request_too_large' => 'The gateway request is too large.',
            'concurrency_limited', 'rate_limited' => 'The agent reached its request limit.',
            'upstream_error' => 'The configured service returned an error.',
            default => 'The gateway could not complete the request.',
        };

        return response()->json(['error' => [
            'code' => $failure->outcome,
            'message' => $message,
            'request_id' => $requestId,
        ]], $failure->status);
    }
}
