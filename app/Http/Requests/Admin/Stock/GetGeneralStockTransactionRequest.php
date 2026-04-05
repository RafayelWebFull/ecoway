<?php

namespace App\Http\Requests\Admin\Stock;

use App\Enums\StockLoadingStatusEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetGeneralStockTransactionRequest extends FormRequest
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
            'start_date' => ['date_format:Y-m-d'],
            'end_date' => ['date_format:Y-m-d'],
            'code' => ['min:3'],
            'brand_id' => [Rule::exists('brands', 'id')],
            'state' => [Rule::in(array_map(fn ($enum) => $enum->value, StockLoadingStatusEnum::cases()))],
            'page' => ['integer'],
            'per_page' => ['integer'],
        ];
    }
}
