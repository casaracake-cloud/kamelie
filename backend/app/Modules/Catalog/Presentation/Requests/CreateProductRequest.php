<?php

namespace App\Modules\Catalog\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateProductRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $type = strtolower((string) $this->input('type'));
        if (in_array($type, ['simple', 'recipe', 'product', 'insumo'], true)) {
            $this->merge(['type' => 'physical']);
        }

        $rawTypes = ['rawmaterial', 'raw_material', 'raw-material', 'insumo', 'materia_prima'];
        if (in_array(strtolower((string) $this->input('product_type')), $rawTypes, true)) {
            $this->merge(['product_type' => 'RawMaterial']);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:1', 'max:255'],
            'category_id' => ['required', 'uuid'],
            'brand_id' => ['nullable', 'uuid'],
            'base_unit_id' => ['required', 'uuid'],
            'type' => ['required', 'string', 'in:physical,service'],
            'product_type' => ['nullable', 'string', 'in:RawMaterial,SemiFinished,FinishedGood'],
            'base_price' => ['nullable', 'numeric', 'min:0'],
            'image_url' => ['nullable', 'image', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.in' => 'El formato debe ser Producto fisico o Servicio.',
            'product_type.in' => 'El uso del producto no es valido.',
        ];
    }
}