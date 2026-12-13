<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// validation du PATCH /api/products/{id}/price (exercice 1)
class PriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'price' => ['required', 'numeric', 'min:0'],
        ];
    }
}
