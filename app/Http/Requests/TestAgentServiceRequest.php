<?php

namespace App\Http\Requests;

use App\Services\AgentGateway\Destination;
use Closure;

class TestAgentServiceRequest extends SaveAgentServiceRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['name'], $rules['slug']);

        $rules['probe_path'] = [
            'bail', 'required', 'string', 'max:2048',
            function (string $attribute, string $path, Closure $fail): void {
                if (! Destination::path($path)) {
                    $fail('Enter a relative path such as /api/health.');
                }
            },
        ];

        return $rules;
    }
}
