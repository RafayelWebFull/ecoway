<?php

namespace App\Http\Requests\Registration;

use App\Enums\DocumentTypeEnum;
use App\Rules\PhoneNumberValidationRule;
use App\Rules\RetiredStatusValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RegistrationByPartnerRequest extends FormRequest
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
            'parent_ssid' => [
                'required',
                Rule::exists('users', 'ssid'),
                new RetiredStatusValidationRule(),
            ],
            'name' => ['required'],
            'phone_number' => [
                'required',
                new PhoneNumberValidationRule(),
                Rule::unique('users', 'phone_number'),
            ],
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email'),
            ],
            'birthdate' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:'.now()->subYears(config('company.age_limit_before'))->format('Y-m-d'),
                'after_or_equal:'.now()->subYears(config('company.age_limit_after'))->format('Y-m-d'),
            ],
            'document_number' => ['required', Rule::unique('user_settings', 'document_number')],
            'address' => ['required'],
            'address2' => ['nullable'],
            'local_country_id' => ['required', Rule::exists('local_countries', 'id')],
            'document_type' => ['required', Rule::in(array_column(DocumentTypeEnum::cases(), 'value'))],
            'local_country_region_id' => ['required', Rule::exists('local_country_regions', 'id')],
            'nationality_id' => ['required', Rule::exists('nationalities', 'id')],
        ];
    }
}
