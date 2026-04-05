<?php

namespace App\Http\Requests\DeliverAccount;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class MakeReadDeliveryRequestsRequest extends FormRequest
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
            'delivery_request_ids' => ['required', 'array'],
            'delivery_request_ids.*' => ['required', 'integer', Rule::exists('delivery_withdraw_requests', 'id')],
        ];
    }
}
