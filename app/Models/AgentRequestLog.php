<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['agent_id', 'agent_service_id', 'agent_name', 'service_name', 'method', 'matched_rule', 'outcome', 'status', 'latency_ms'])]
class AgentRequestLog extends Model
{
    use HasUlids;

    public const UPDATED_AT = null;
}
