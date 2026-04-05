<?php

namespace App\Http\Requests\Registration;

use App\Enums\DocumentTypeEnum;
use App\Enums\RoleEnum;
use App\Rules\PhoneNumberValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RegisterRoleRequest extends FormRequest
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
            'name' => ['required'],
            'phone_number' => [
                'nullable',
                new PhoneNumberValidationRule(),
                'max:64',
            ],
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email'),
            ],
            'password' => ['required', 'min:8'],
            'finance_password' => ['required', 'min:8'],
            'birthdate' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:'.now()->subYears(config('company.age_limit_before'))->format('Y-m-d'),
                'after_or_equal:'.now()->subYears(config('company.age_limit_after'))->format('Y-m-d'),
            ],
            'role' => ['required', 'integer', Rule::in(array_column(RoleEnum::cases(), 'value'))],
        ];
    }
}
