<?php

namespace App\Modules\Organization\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'tax_identifier' => ['required', 'string', 'min:3', 'max:30', 'unique:companies'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'El nombre de la empresa es obligatorio.',
            'name.min' => 'El nombre debe tener al menos 2 caracteres.',
            'tax_identifier.required' => 'El identificador fiscal (NIT) es obligatorio.',
            'tax_identifier.unique' => 'Ya existe una empresa con este identificador fiscal.',
        ];
    }
}
