<?php

namespace App\Http\Requests\User;

use App\Enums\WalletTypeEnum;
use App\Rules\DecimalCurrencyValueRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetUsersWalletByTypeRequest extends FormRequest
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
     * amount_from and amount_to should be a number with up to 14 digits before the decimal
     * and up to 2 digits after the decimal. The number must be greater than 0.
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'wallet_type' => ['required', Rule::in(array_column(WalletTypeEnum::cases(), 'value'))],
            'amount_from' => [new DecimalCurrencyValueRule()],
            'amount_to' => [new DecimalCurrencyValueRule()],
            'per_page' => ['integer'],
            'page' => ['integer'],
        ];
    }
}
