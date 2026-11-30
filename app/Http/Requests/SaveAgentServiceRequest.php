<?php

namespace App\Http\Requests;

use App\Models\AgentService;
use App\Models\Organisation;
use App\Services\AgentGateway\Destination;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveAgentServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('organisation'));
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        /** @var Organisation $organisation */
        $organisation = $this->route('organisation');
        $service = $this->route('agentService');

        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => $service instanceof AgentService ? ['prohibited'] : [
                'required', 'string', 'max:64', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/',
                Rule::unique('agent_services')->where('organisation_id', $organisation->id),
            ],
            'origin' => ['required', 'string', 'max:255'],
            'auth_type' => ['required', Rule::in(['bearer', 'header'])],
            'auth_header' => ['exclude_unless:auth_type,header', 'required', 'string', 'max:64'],
            'agent_credential_id' => ['required', 'ulid', Rule::exists('agent_credentials', 'id')->where('organisation_id', $organisation->id)],
            'request_headers' => ['nullable', 'string', 'max:1500'],
            ...($this->isStructured() ? [
                'rules' => ['required', 'array', 'list', 'min:1', 'max:50'],
                'rules.*' => ['required', 'array:method,match,path'],
                'rules.*.method' => ['required', Rule::in(Destination::Methods)],
                'rules.*.match' => ['required', Rule::in(['exact', 'prefix'])],
                'rules.*.path' => ['required', 'string', 'max:255'],
            ] : ['rules' => ['required', 'string', 'max:8192']]),
        ];
    }

    /** @return list<\Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if (Destination::baseUrl($this->string('origin')->toString()) === null) {
                $validator->errors()->add('origin', 'Enter a public HTTPS base URL on port 443, such as https://api.example.com or https://api.example.com/api/v1.');
            }

            if ($this->input('auth_type') === 'header' && ! Destination::allowedHeader(strtolower($this->string('auth_header')->toString()))) {
                $validator->errors()->add('auth_header', 'Enter a supported HTTP header name.');
            }

            $headers = $this->headerNames();
            if (count($headers) > 20 || array_any($headers, fn (string $header): bool => ! Destination::allowedHeader($header))) {
                $validator->errors()->add('request_headers', 'Enter up to 20 supported headers, separated by commas or new lines.');
            }

            if ($this->isStructured()) {
                foreach ($this->input('rules') as $index => $rule) {
                    if (! Destination::path($rule['path']) || strlen($this->rulePath($rule)) > 255) {
                        $validator->errors()->add("rules.{$index}.path", 'Enter a path that starts with /. Use the match selector to include subpaths.');
                    }
                }

                return;
            }

            $rules = $this->pathRules();
            if (count($rules) < 1 || count($rules) > 50 || array_any($rules, function (array $rule): bool {
                $path = $rule['path'];

                return ! in_array($rule['method'], Destination::Methods, true)
                    || strlen($path) > 255
                    || ! Destination::path(str_ends_with($path, '/*') ? substr($path, 0, -1) : $path);
            })) {
                $validator->errors()->add('rules', 'Enter up to 50 rules, one per line, such as GET /v1/models or POST /v1/messages/*. Use literal path segments and an optional final /*.');
            }
        }];
    }

    /** @return array<string, mixed> */
    public function attributesForService(): array
    {
        return [
            ...$this->validated(),
            'origin' => Destination::baseUrl($this->string('origin')->toString())['url'] ?? null,
            'auth_header' => $this->input('auth_type') === 'header' ? strtolower($this->string('auth_header')->toString()) : null,
            'request_headers' => $this->headerNames(),
            'rules' => $this->pathRules(),
        ];
    }

    /** @return list<string> */
    private function headerNames(): array
    {
        return array_values(array_unique(preg_split('/[\s,]+/', strtolower($this->string('request_headers')->toString()), -1, PREG_SPLIT_NO_EMPTY) ?: []));
    }

    private function isStructured(): bool
    {
        return is_array($this->input('rules'));
    }

    /** @param array{method: string, match: string, path: string} $rule */
    private function rulePath(array $rule): string
    {
        return $rule['match'] === 'prefix' ? rtrim($rule['path'], '/').'/*' : $rule['path'];
    }

    /** @return list<array{method: string, path: string}> */
    private function pathRules(): array
    {
        $rules = [];
        if ($this->isStructured()) {
            foreach ($this->input('rules') as $rule) {
                $path = $this->rulePath($rule);
                $rules[$rule['method'].' '.$path] = ['method' => $rule['method'], 'path' => $path];
            }

            return array_values($rules);
        }

        foreach (preg_split('/\R/', $this->string('rules')->toString(), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $line) {
            [$method, $path] = array_pad(preg_split('/[ \t]+/', trim($line), 2) ?: [], 2, '');
            $method = strtoupper($method);
            $rules[$method.' '.$path] = ['method' => $method, 'path' => $path];
        }

        return array_values($rules);
    }
}
