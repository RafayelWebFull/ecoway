<?php

namespace App\Http\Requests\WarehouseAccount;

use App\Enums\ReturnProductOrderStatusEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ChangeStatusRequest extends FormRequest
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
            'return_product_order_id' => [
                'required',
                'integer',
                Rule::exists('return_product_orders', 'id'),
            ],
            'status' => [
                'required',
                'int',
                Rule::in(array_map(fn ($enum) => $enum->value, ReturnProductOrderStatusEnum::cases())),
            ],
        ];
    }
}
