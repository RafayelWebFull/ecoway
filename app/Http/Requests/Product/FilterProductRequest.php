<?php

namespace App\Http\Requests\Product;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class FilterProductRequest extends FormRequest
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
            'category' => ['array'],
            'category.*' => [Rule::exists('product_categories', 'id')],
            'brand' => ['array'],
            'brand.*' => [Rule::exists('brands', 'id')],
            'search' => ['string', 'min:3'],
            'per_page' => ['integer'],
            'page' => ['integer'],
            'order.*' => ['array', 'min:2', 'max:2'],
            'first_promotion' => ['bool'],
            'is_select_promotion' => ['bool']
        ];
    }
}
