<?php

namespace App\Modules\Users\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Asumimos middleware manejando auth
    }

    public function rules(): array
    {
        return [
            'identity_id' => ['required', 'uuid', 'exists:identities,id'],
            'role_id'     => ['required', 'uuid', 'exists:roles,id'],
            'first_name'  => ['required', 'string', 'min:2', 'max:100'],
            'last_name'   => ['required', 'string', 'min:2', 'max:100'],
        ];
    }
}
