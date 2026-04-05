<?php

namespace App\Http\Requests\BranchAccount;

use App\Enums\StockOrderStatusEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetBranchStockOrderRequest extends FormRequest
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
            'start_date' => ['date_format:Y-m-d'],
            'end_date' => ['date_format:Y-m-d'],
            'order_number' => ['string'],
            'status' => [Rule::in(array_map(fn ($enum) => $enum->value, StockOrderStatusEnum::cases()))],
            'code' => ['min:3'],
            'per_page' => ['integer'],
            'page' => ['integer'],
        ];
    }
}
