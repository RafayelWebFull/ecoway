<?php

namespace App\Http\Requests\Cart;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckQuantityRequest extends FormRequest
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
     *
     *@var array<
     *   array{
     *     product_color_id: integer,
     *     quantity: integer,
     *   }
     * > $validatedData
     */
    public function rules(): array
    {
        return [
            'cart' => ['required', 'array'],
            'cart.*.product_color_id' => ['required', Rule::exists('product_colors', 'id')],
            'cart.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }
}
