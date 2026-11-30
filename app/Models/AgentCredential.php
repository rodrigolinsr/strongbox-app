<?php

namespace App\Models;

use Database\Factories\AgentCredentialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'source', 'secret_id', 'ciphertext', 'nonce', 'algorithm', 'key_version'])]
class AgentCredential extends Model
{
    /** @use HasFactory<AgentCredentialFactory> */
    use HasFactory, HasUlids;

    protected $hidden = ['ciphertext', 'nonce', 'algorithm', 'key_version', 'secret_id'];

    /** @return BelongsTo<Secret, $this> */
    public function secret(): BelongsTo
    {
        return $this->belongsTo(Secret::class);
    }

    public function available(): bool
    {
        return $this->source === 'project' ? $this->secret_id !== null : $this->ciphertext !== null;
    }
}
