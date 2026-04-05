<?php

namespace App\Http\Requests\UpdateProfileRequest;

use App\Enums\DocumentTypeEnum;
use App\Rules\PhoneNumberValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateProfileRequestRequest extends FormRequest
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
            'name' => ['string', 'max:255'],
            'phone_number' => [
                'nullable',
                new PhoneNumberValidationRule(),
                Rule::unique('users', 'phone_number')->ignore($this->user()->id, 'id'),
            ],
            'email' => ['email', Rule::unique('users')->ignore($this->user()->id, 'id')],
            'birthdate' => [
                'date_format:Y-m-d',
                'before_or_equal:'.now()->subYears(config('company.age_limit_before'))->format('Y-m-d'),
                'after_or_equal:'.now()->subYears(config('company.age_limit_after'))->format('Y-m-d'),
            ],
            'document_type' => [Rule::in(array_column(DocumentTypeEnum::cases(), 'value'))],
            'document_number' => [
                Rule::unique('user_settings', 'document_number')
                    ->ignore($this->user()->settings->document_number, 'document_number'),
            ],
            'address' => ['string', 'max:255'],
            'address2' => ['string', 'max:255'],
            'document_image' => ['image', 'mimes:jpeg,jpg,bmp,png,webp', 'max:2000'],
            'local_country_id' => [Rule::exists('local_countries', 'id')],
            'local_country_region_id' => [Rule::exists('local_country_regions', 'id')],
            'nationality_id' => [Rule::exists('nationalities', 'id')],
        ];
    }
}
