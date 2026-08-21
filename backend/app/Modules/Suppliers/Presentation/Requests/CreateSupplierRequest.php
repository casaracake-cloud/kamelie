<?php

namespace App\Modules\Suppliers\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateSupplierRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array {
        return [
            'company_id' => ['required', 'uuid'],
            'name' => ['required', 'string', 'max:255'],
            'tax_id' => ['required', 'string', 'max:100'],
        ];
    }
}
