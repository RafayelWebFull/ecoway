<?php

namespace App\Http\Requests\Admin;

use App\Enums\WalletTypeEnum;
use App\Rules\DecimalCurrencyValueRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class DepositAdminAccountRequest extends FormRequest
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
            'wallet_type' => ['required', Rule::in(array_column(WalletTypeEnum::cases(), 'value'))],
            'amount' => [
                'required',
                new DecimalCurrencyValueRule(),
            ],
        ];
    }
}
