<?php

namespace App\Services\AgentGateway;

use RuntimeException;

class GatewayFailure extends RuntimeException
{
    public function __construct(public readonly string $outcome, public readonly int $status = 502)
    {
        parent::__construct($outcome);
    }
}
