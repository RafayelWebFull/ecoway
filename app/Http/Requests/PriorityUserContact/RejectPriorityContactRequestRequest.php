<?php

namespace App\Http\Requests\PriorityUserContact;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RejectPriorityContactRequestRequest extends FormRequest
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
            'requests' => ['required', 'array'],
            'requests.*' => [
                'required',
                'integer',
                Rule::exists('update_priority_contact_requests', 'id'),
            ],
        ];
    }
}
