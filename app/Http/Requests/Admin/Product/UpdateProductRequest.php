<?php

namespace App\Http\Requests\Admin\Product;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'product_color_id' => ['required', Rule::exists('product_colors', 'id')],
            'available_quantity' => ['integer'],
            'available_gft' => ['integer'],
            'is_available' => ['boolean'],
            'is_new' => ['boolean'],
            'is_new_color' => ['boolean'],
            'is_restocked' => ['boolean'],
            'is_bestseller' => ['boolean'],
        ];
    }
}
