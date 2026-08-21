<?php

namespace App\Modules\Organization\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateCashRegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'point_of_sale_id' => ['required', 'uuid'],
        ];
    }
}
