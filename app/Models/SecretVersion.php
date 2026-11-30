<?php

namespace App\Models;

use Database\Factories\SecretVersionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['version', 'ciphertext', 'nonce', 'algorithm', 'key_version', 'created_by', 'actor_type', 'actor_id', 'change_note'])]
#[Hidden(['ciphertext', 'nonce'])]
class SecretVersion extends Model
{
    /** @use HasFactory<SecretVersionFactory> */
    use HasFactory, HasUlids;

    /**
     * @return BelongsTo<Secret, $this>
     */
    public function secret(): BelongsTo
    {
        return $this->belongsTo(Secret::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
