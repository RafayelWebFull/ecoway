<?php

namespace App\Http\Requests\DeliverAccount;

use App\Enums\WithdrawRequestStatusEnum;
use App\Enums\WithdrawRequestTypeEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetDeliveryWithdrawRequestRequest extends FormRequest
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
            'period_id' => ['integer', Rule::exists('periods', 'id')],
            'delivery_id' => ['integer', Rule::exists('users', 'id')],
            'status' => ['integer', Rule::in(array_column(WithdrawRequestStatusEnum::cases(), 'value'))],
            'type' => ['required', 'integer', Rule::in(WithdrawRequestTypeEnum::cases(), 'value')],
        ];
    }
}
