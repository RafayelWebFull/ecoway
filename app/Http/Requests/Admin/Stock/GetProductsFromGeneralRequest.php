<?php

namespace App\Http\Requests\Admin\Stock;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetProductsFromGeneralRequest extends FormRequest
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
            'brand_id' => ['integer', Rule::exists('brands', 'id')],
            'code' => ['string', 'min:3'],
            'name' => ['string', 'min:3'],
            'per_page' => ['integer'],
            'page' => ['integer'],
        ];
    }
}
