<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SecretResource extends JsonResource
{
    /** @return array{id: string, key: string, current_version: int, created_at: string, updated_at: string} */
    public function toArray(Request $request): array
    {
        return ['id' => $this->resource->id, 'key' => $this->resource->key, 'current_version' => $this->resource->current_version, 'created_at' => $this->resource->created_at->toISOString(), 'updated_at' => $this->resource->updated_at->toISOString()];
    }
}
