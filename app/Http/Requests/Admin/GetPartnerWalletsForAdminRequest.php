<?php

namespace App\Http\Requests\Admin;

use App\Rules\DecimalCurrencyValueRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class GetPartnerWalletsForAdminRequest extends FormRequest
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
            'search_partner_name_or_ssid' => ['string', 'min:3'],
            'search_mentor_name_or_ssid' => ['string', 'min:3'],
            'amount_from' => [new DecimalCurrencyValueRule()],
            'amount_to' => [new DecimalCurrencyValueRule()],
            'rank_more_than_zero' => ['boolean'],
            'role_more_than_zero' => ['boolean'],
            'is_priority' => ['boolean'],
            'is_active' => ['boolean'],
            'is_blocked' => ['boolean'],
            'is_wallet_blocked' => ['boolean'],
            'per_page' => ['integer'],
            'page' => ['integer'],
        ];
    }
}
