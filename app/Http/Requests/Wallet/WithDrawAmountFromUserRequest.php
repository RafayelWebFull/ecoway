<?php

namespace App\Http\Requests\Wallet;

use App\Enums\WalletTypeEnum;
use App\Rules\CheckAmountAvailabilityValidationRule;
use App\Rules\DecimalCurrencyValueRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class WithDrawAmountFromUserRequest extends FormRequest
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
            'withdrawer_id' => ['required', Rule::exists('users', 'id')],
            'description' => ['required', 'string', 'max:255'],
            'amount' => [
                'required',
                new DecimalCurrencyValueRule(),
                new CheckAmountAvailabilityValidationRule(
                    $this->input('withdrawer_id'),
                    $this->input('wallet_type'),
                ),
            ],
            'wallet_type' => ['required',  Rule::in(array_map(fn ($enum) => $enum->value, WalletTypeEnum::cases()))],
        ];
    }
}
