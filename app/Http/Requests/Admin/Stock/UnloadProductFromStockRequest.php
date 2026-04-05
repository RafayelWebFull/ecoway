<?php

namespace App\Http\Requests\Admin\Stock;

use App\Enums\StockTypeEnum;
use App\Rules\UnloadProductFromStockValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UnloadProductFromStockRequest extends FormRequest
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
            'product_color_id' => ['required', 'integer', Rule::exists('stocks', 'product_color_id')],
            'type' => ['required', Rule::in(StockTypeEnum::DEFECT->value, StockTypeEnum::SERVICE->value)],
            'count' => [
                'required',
                'integer',
                'min:1',
                new UnloadProductFromStockValidationRule(
                    $this->input('type'),
                    $this->input('product_color_id'),
                ),
            ],
        ];
    }
}
