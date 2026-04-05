<?php

namespace App\Http\Requests\Admin\StockOrder;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Rules\StockTypeValidationRule;
final class CreateStockOrderRequest extends FormRequest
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
            'stock_type_from' => [
                'required',
                'integer',
                new StockTypeValidationRule(),
            ],
            'stock_type_to' => [
                'required',
                'integer',
                new StockTypeValidationRule(),
            ],
            'stocks' => [
                'required',
                'array',
                'min:1',
            ],
            'stocks.*.stock_id' => [
                'integer',
                Rule::exists('stocks','id'),
            ],
            'stocks.*.product_color_id' => [
                'integer',
                Rule::exists('product_colors','id'),
            ],
            'stocks.*.count' => [
                'integer',
                'min:1',
            ],
        ];
    }
}
