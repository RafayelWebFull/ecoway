<?php

namespace App\Http\Requests\Admin\Product;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class OrderFilterRequest extends FormRequest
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
            'language_code' => ['required', 'string', Rule::exists('languages', 'locale')],
            'brand_id' => [Rule::exists('brands', 'id')],
            'code' => ['min: 3'],
            'is_available' => ['boolean'],
            'is_new' => ['boolean'],
            'is_new_color' => ['boolean'],
            'is_restocked' => ['boolean'],
            'is_bestseller' => ['boolean'],
            'is_out_of_stock' => ['boolean'],
            'per_page' => ['integer', 'min:1'],
            'page' => ['integer', 'min:1'],
        ];
    }
}
