<?php

namespace App\Http\Requests;

use App\Models\Secret;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSecretRequest extends FormRequest
{
    public function authorize(): bool
    {
        $secret = $this->route('secret');

        return $secret instanceof Secret && ($this->user()?->can('update', $secret) ?? false);
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return ['value' => ['sometimes', 'nullable', 'string', 'max:65535'], 'description' => ['sometimes', 'nullable', 'string', 'max:65535'], 'change_note' => ['nullable', 'string', 'max:65535']];
    }
}
