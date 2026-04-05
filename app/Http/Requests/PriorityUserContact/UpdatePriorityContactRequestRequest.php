<?php

namespace App\Http\Requests\PriorityUserContact;

use App\Enums\PriorityUserContactTypeEnum;
use App\Enums\PriorityUserSocialEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdatePriorityContactRequestRequest extends FormRequest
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
            'contacts' => ['required', 'array'],
            'contacts.*.type' => [
                'required',
                Rule::in(array_column(PriorityUserContactTypeEnum::cases(), 'value')),
            ],
            'contacts.*.sub_type' => [
                Rule::in(array_column(PriorityUserSocialEnum::cases(), 'value')),
            ],
            'contacts.*.nick_name' => [
                'string',
                'max:255',
            ],
            'contacts.*.contact' => ['required', 'string', 'max:255'],
        ];
    }
}
