<?php

namespace App\Http\Requests\Admin\StockAnalytics;

use App\Rules\WarehouseIdFilterValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class GetStockAnalyticsRequest extends FormRequest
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
            'warehouse_id' => [
                'integer',
                new WarehouseIdFilterValidationRule(),
            ],
            'start_date' => ['date_format:Y-m-d'],
            'end_date' => ['date_format:Y-m-d'],
            'brands' => ['array'],
            'brands.*' => [Rule::exists('brands', 'id')],
            'products' => ['array'],
            'products.*' => [Rule::exists('product_colors', 'id')],
            'per_page' => ['integer', 'gte:0'],
            'page' => ['integer', 'gte:0'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $errors = $validator->errors()->all();

        throw new HttpResponseException(response()->json([
            'errors' => $errors,
        ], ResponseAlias::HTTP_UNPROCESSABLE_ENTITY));
    }
}
