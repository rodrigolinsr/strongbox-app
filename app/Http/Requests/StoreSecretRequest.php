<?php

namespace App\Http\Requests;

use App\Models\Environment;
use App\Models\Secret;
use Illuminate\Foundation\Http\FormRequest;

class StoreSecretRequest extends FormRequest
{
    public function authorize(): bool
    {
        $environment = $this->route('environment');

        return $environment instanceof Environment && ($this->user()?->can('create', [Secret::class, $environment]) ?? false);
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return ['key' => ['required', 'string', 'max:255', 'regex:/\A[A-Za-z_][A-Za-z0-9_]*\z/'], 'value' => ['required', 'string', 'max:65535'], 'description' => ['nullable', 'string', 'max:65535'], 'change_note' => ['nullable', 'string', 'max:65535']];
    }
}
