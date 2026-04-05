<?php

namespace App\Http\Requests\Admin\Order;

use App\Rules\CheckOrderForAddedProductValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetProductsForUpdateOrderRequest extends FormRequest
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
            'order_id' => [
                'required',
                Rule::exists('orders', 'id'),
                new CheckOrderForAddedProductValidationRule(),
            ],
            'product_code_or_name' => [
                'required',
                'min:3',
            ]
        ];
    }
}
