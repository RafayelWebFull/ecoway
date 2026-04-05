<?php

namespace App\Http\Requests\User;

use App\Enums\DocumentTypeEnum;
use App\Enums\RoleEnum;
use App\Rules\PhoneNumberValidationRule;
use App\Rules\UpdateRoleValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateUserByAdminRequest extends FormRequest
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
            'user_id' => [Rule::exists('users', 'id')],
            'parent_ssid' => [Rule::exists('users', 'ssid')],
            'name' => ['string', 'max:255'],
            'phone_number' => [
                'nullable',
                new PhoneNumberValidationRule(),
                Rule::unique('users', 'phone_number')
                    ->ignore($this->input('user_id'), 'id'),
            ],
            'password' => ['min:8'],
            'finance_password' => ['min:8'],
            'email' => [
                'email',
                Rule::unique('users', 'email')
                    ->ignore($this->input('user_id'), 'id'),
            ],
            'birthdate' => [
                'date_format:Y-m-d',
                'before_or_equal:'.now()->subYears(config('company.age_limit_before'))->format('Y-m-d'),
                'after_or_equal:'.now()->subYears(config('company.age_limit_after'))->format('Y-m-d'),
            ],
            'document_number' => [
                Rule::unique('user_settings', 'document_number')
                    ->ignore($this->input('user_id'), 'user_id'),
            ],
            'address' => ['max:255'],
            'address2' => ['max:255'],
            'local_country_id' => [Rule::exists('local_countries', 'id')],
            'document_type' => [Rule::in(array_column(DocumentTypeEnum::cases(), 'value'))],
            'local_country_region_id' => [Rule::exists('local_country_regions', 'id')],
            'nationality_id' => [Rule::exists('nationalities', 'id')],
            'is_blocked' => ['boolean'],
            'role' => [
                'integer',
                Rule::in(array_column(RoleEnum::cases(), 'value')),
                new UpdateRoleValidationRule($this->input('user_id')),
            ],
        ];
    }
}
