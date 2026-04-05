<?php

namespace App\Http\Requests\Transaction;

use App\Enums\TransactionActionEnum;
use App\Enums\TransactionCurrencyTypeEnum;
use App\Enums\TransactionReasonEnum;
use App\Enums\WalletTypeEnum;
use App\Rules\DecimalCurrencyValueRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetTransactionRequestForAdmin extends FormRequest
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
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'start_date' => ['date_format:Y-m-d'],
            'end_date' => ['date_format:Y-m-d'],
            'sender_ssid_or_name' => ['string'],
            'receiver_ssid_or_name' => ['string'],
            'amount_from' => [new DecimalCurrencyValueRule()],
            'amount_to' => [new DecimalCurrencyValueRule()],
            'wallet_type' => ['required', Rule::in(array_column(WalletTypeEnum::cases(), 'value'))],
            'currency_type' => [Rule::in(array_column(TransactionCurrencyTypeEnum::cases(), 'value'))],
            'reason' => [Rule::in(array_column(TransactionReasonEnum::cases(), 'value'))],
            'action' => [Rule::in(array_column(TransactionActionEnum::cases(), 'value'))],
            'per_page' => ['integer', 'gte:0'],
            'page' => ['integer', 'gte:0'],
        ];
    }
}
