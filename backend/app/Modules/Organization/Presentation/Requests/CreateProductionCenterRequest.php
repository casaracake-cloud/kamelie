<?php

namespace App\Modules\Organization\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateProductionCenterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'branch_id' => ['required', 'uuid'],
        ];
    }
}
