<?php

namespace App\Http\Requests\Settings;

use App\Concerns\PasswordValidationRules;
use App\Models\Organisation;
use App\Models\OrganisationMember;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ProfileDeleteRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => $this->currentPasswordRules(),
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $isSoleOwner = Organisation::query()
                    ->where(function ($query): void {
                        $query->where('created_by', $this->user()->id)
                            ->orWhereHas('members', function ($members): void {
                                $members->where('users.id', $this->user()->id)
                                    ->where('organisation_members.role', OrganisationMember::RoleOwner);
                            });
                    })
                    ->whereDoesntHave('members', function ($query): void {
                        $query->where('users.id', '!=', $this->user()->id)
                            ->where('organisation_members.role', OrganisationMember::RoleOwner);
                    })
                    ->exists();

                if ($isSoleOwner) {
                    $validator->errors()->add(
                        'account',
                        __('Transfer ownership or delete your owned organizations before deleting your account.'),
                    );
                }
            },
        ];
    }
}
