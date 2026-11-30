<?php

namespace App\Models;

use Database\Factories\AgentServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property list<string> $request_headers
 * @property list<array{method: string, path: string}> $rules
 */
#[Fillable(['agent_credential_id', 'name', 'slug', 'origin', 'auth_type', 'auth_header', 'request_headers', 'rules'])]
class AgentService extends Model
{
    /** @use HasFactory<AgentServiceFactory> */
    use HasFactory, HasUlids;

    /** @return BelongsTo<AgentCredential, $this> */
    public function credential(): BelongsTo
    {
        return $this->belongsTo(AgentCredential::class, 'agent_credential_id');
    }

    /** @return BelongsToMany<Agent, $this> */
    public function agents(): BelongsToMany
    {
        return $this->belongsToMany(Agent::class, 'agent_service_grants');
    }

    protected function casts(): array
    {
        return ['request_headers' => 'array', 'rules' => 'array'];
    }
}
