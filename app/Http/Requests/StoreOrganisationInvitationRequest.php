<?php

namespace App\Http\Requests;

use App\Models\Organisation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class StoreOrganisationInvitationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('invite', $this->route('organisation')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'send_mail' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $organisation = $this->route('organisation');

                if (! $organisation instanceof Organisation || $validator->errors()->has('email')) {
                    return;
                }

                $email = Str::lower($this->string('email')->toString());

                if ($organisation->members()->where('email', $email)->exists()) {
                    $validator->errors()->add('email', 'This person is already a member of the organization.');

                    return;
                }

                if ($organisation->invitations()
                    ->where('email', $email)
                    ->whereNull('accepted_at')
                    ->whereNull('revoked_at')
                    ->where('expires_at', '>', now())
                    ->exists()) {
                    $validator->errors()->add('email', 'A valid invitation is already pending for this email address.');
                }
            },
        ];
    }
}
