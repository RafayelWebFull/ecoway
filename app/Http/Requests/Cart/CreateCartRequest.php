<?php

namespace App\Http\Requests\Cart;

use App\Rules\ValidateProductColorQuantity;
use App\Rules\ValidateProductColorsQuantity;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CreateCartRequest extends FormRequest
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
            'product_color_ids' => ['nullable', 'array'],
            'promotion_id' => ['nullable', Rule::exists('promotions', 'id')],
            'product_color_ids.*.id' => ['required_with:product_color_ids', Rule::exists('product_colors', 'id')],
            'product_color_ids.*.promotion_id' => ['required_with:product_color_ids', Rule::exists('promotions', 'id')],
            'set_quantity' => ['nullable', 'numeric', 'gt:0', new ValidateProductColorsQuantity($this->product_color_ids ?? [])],
            'product_color_id' => ['required', Rule::exists('product_colors', 'id')],
            'quantity' => ['required', 'numeric', 'gt:0', new ValidateProductColorQuantity($this->product_color_id)],
        ];
    }
}
