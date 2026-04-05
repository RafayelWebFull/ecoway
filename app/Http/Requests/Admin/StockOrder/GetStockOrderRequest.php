<?php

namespace App\Http\Requests\Admin\StockOrder;

use App\Enums\StockOrderStatusEnum;
use App\Rules\UserRoleValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetStockOrderRequest extends FormRequest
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
            'user_id' => [
                'integer',
                Rule::exists('users', 'id'),
                new UserRoleValidationRule(),
            ],
            'status' => [Rule::in(array_map(fn ($enum) => $enum->value, StockOrderStatusEnum::cases()))],
            'code' => ['min:3'],
            'per_page' => ['integer'],
            'page' => ['integer'],
        ];
    }
}
