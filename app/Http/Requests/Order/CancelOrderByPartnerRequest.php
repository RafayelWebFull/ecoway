<?php

namespace App\Http\Requests\Order;

use App\Rules\CancelOrderByPartnerValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CancelOrderByPartnerRequest extends FormRequest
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
                new CancelOrderByPartnerValidationRule(),
            ],
        ];
    }
}
