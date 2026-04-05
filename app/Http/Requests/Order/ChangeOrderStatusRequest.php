<?php

namespace App\Http\Requests\Order;

use App\Enums\ChangeableStatusEnum;
use App\Enums\OrderStatusEnum;
use App\Rules\ChangeOrderStatusValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ChangeOrderStatusRequest extends FormRequest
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
            'order_number' => [
                'required',
                Rule::exists('orders', 'id'),
                new ChangeOrderStatusValidationRule($this->input('status')),
            ],
            'status' => [
                'required',
                Rule::in(array_map(fn ($enum) => $enum->value, OrderStatusEnum::cases())),
            ],
            'delivery_id' => [Rule::exists('users', 'id')],
        ];
    }
}
