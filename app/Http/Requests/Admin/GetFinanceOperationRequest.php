<?php

namespace App\Http\Requests\Admin;

use App\Enums\TransactionCurrencyTypeEnum;
use App\Rules\DecimalCurrencyValueRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetFinanceOperationRequest extends FormRequest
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
            'sender_name_or_ssid' => ['string', 'min:3'],
            'receiver_name_or_ssid' => ['string', 'min:3'],
            'description' => ['string', 'min:3'],
            'currency_type' => [Rule::in(array_column(TransactionCurrencyTypeEnum::cases(), 'value'))],
            'operation_number' => ['integer'],
            'amount_from' => [new DecimalCurrencyValueRule()],
            'amount_to' => [new DecimalCurrencyValueRule()],
            'per_page' => ['integer', 'gt:0'],
            'page' => ['integer', 'gt:0'],
        ];
    }
}
