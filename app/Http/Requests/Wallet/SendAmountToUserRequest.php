<?php

namespace App\Http\Requests\Wallet;

use App\Enums\WalletTypeEnum;
use App\Rules\CheckAmountAvailabilityValidationRule;
use App\Rules\DecimalCurrencyValueRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SendAmountToUserRequest extends FormRequest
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
            'receiver_id' => ['required', Rule::exists('users', 'id')],
            'description' => ['required', 'string', 'max:255'],
            'amount' => [
                'required',
                new DecimalCurrencyValueRule(),
                new CheckAmountAvailabilityValidationRule(
                    auth()->id(),
                    $this->input('wallet_type'),
                ),
            ],
            'wallet_type' => ['required',  Rule::in(array_map(fn ($enum) => $enum->value, WalletTypeEnum::cases()))],
        ];
    }
}
