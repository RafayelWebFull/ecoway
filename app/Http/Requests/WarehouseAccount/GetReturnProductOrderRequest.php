<?php

namespace App\Http\Requests\WarehouseAccount;

use App\Enums\ReturnProductOrderStatusEnum;
use App\Rules\UserRoleValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetReturnProductOrderRequest extends FormRequest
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
            'branch_id' => [
                'integer',
                Rule::exists('users', 'id'),
                new UserRoleValidationRule(),
            ],
            'status' => [Rule::in(array_map(fn ($enum) => $enum->value, ReturnProductOrderStatusEnum::cases()))],
            'product_code' => ['min:2'],
            'language_code' => ['required', 'string', Rule::exists('languages', 'locale')],
            'per_page' => ['integer'],
            'page' => ['integer'],
        ];
    }
}
