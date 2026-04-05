<?php

namespace App\Http\Requests\DeliverAccount;

use App\Enums\DeliveryRequestAcceptedStatusEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ChangeDeliveryRequestStatusRequest extends FormRequest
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
            'delivery_request_id' => ['required', 'integer', Rule::exists('delivery_withdraw_requests', 'id')],
            'status' => [
                'required',
                Rule::in(array_map(fn ($case) => $case->value, DeliveryRequestAcceptedStatusEnum::cases())),
            ],
            'comment' => [
                'string',
                'max:255',
                Rule::requiredIf((int) $this->status !== DeliveryRequestAcceptedStatusEnum::ACCEPTED->value),
            ],
            'finance_password' => [
                'string',
                'max:255',
                Rule::requiredIf((int) $this->status !== DeliveryRequestAcceptedStatusEnum::ACCEPTED->value),
            ],
        ];
    }
}
