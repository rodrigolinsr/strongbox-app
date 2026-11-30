<?php

namespace App\Http\Requests;

use App\Models\Organisation;
use App\Models\OrganisationInvitation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RevokeOrganisationInvitationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $invitation = $this->route('invitation');

        $organisation = $this->route('organisation');

        return $invitation instanceof OrganisationInvitation
            && $organisation instanceof Organisation
            && $invitation->organisation_id === $organisation->id
            && ($this->user()?->can('invite', $invitation->organisation) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
        ];
    }
}
