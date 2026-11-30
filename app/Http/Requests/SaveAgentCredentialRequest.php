<?php

namespace App\Http\Requests;

use App\Models\AgentCredential;
use App\Models\Organisation;
use App\Models\Secret;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveAgentCredentialRequest extends FormRequest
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
        $credential = $this->route('agentCredential');
        $name = Rule::unique('agent_credentials')->where('organisation_id', $organisation->id);
        if ($credential instanceof AgentCredential) {
            $name->ignore($credential);
        }

        return [
            'name' => ['required', 'string', 'max:100', $name],
            'source' => ['required', Rule::in(['dedicated', 'project'])],
            'secret_id' => ['exclude_unless:source,project', 'required', 'ulid'],
            'password' => [
                'exclude_unless:source,dedicated',
                Rule::requiredIf(! ($credential instanceof AgentCredential && $credential->source === 'dedicated')),
                'nullable', 'string', 'max:4096', 'regex:/\A[!-~]+\z/',
            ],
        ];
    }

    /** @return list<\Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || $this->input('source') !== 'project') {
                return;
            }

            /** @var Organisation $organisation */
            $organisation = $this->route('organisation');
            $secret = Secret::query()->with('environment.project')
                ->whereHas('environment.project', fn ($query) => $query->where('organisation_id', $organisation->id))
                ->find($this->input('secret_id'));

            if (! $secret || ! $this->user()->can('reveal', $secret)) {
                $validator->errors()->add('secret_id', 'Select an available project secret.');
            }
        }];
    }
}
