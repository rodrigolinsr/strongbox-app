<?php

namespace App\Http\Requests;

use App\Models\Organisation;
use App\Models\ProjectMember;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectMemberRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manageMembers', $this->route('project')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $organisation = $this->route('organisation');

        return [
            'user_id' => ['required', 'ulid', Rule::exists('organisation_members', 'user_id')->where('organisation_id', $organisation instanceof Organisation ? $organisation->id : null)],
            'role' => ['required', 'in:'.ProjectMember::RoleOwner.','.ProjectMember::RoleMember.','.ProjectMember::RoleViewer],
        ];
    }
}
