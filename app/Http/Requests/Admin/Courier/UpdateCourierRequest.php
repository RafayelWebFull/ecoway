<?php

namespace App\Http\Requests\Admin\Courier;

use App\Rules\PhoneNumberValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateCourierRequest extends FormRequest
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
            'name' => ['string'],
            'email' => ['email', Rule::unique('users', 'email')->ignore($this->route('courier'))],
            'phone_number' => ['nullable', new PhoneNumberValidationRule()],
            'local_country_id' => [Rule::exists('local_countries', 'id')],
            'local_country_region_id' => [Rule::exists('local_country_regions', 'id')],
            'password' => ['min:8'],
            'finance_password' => ['min:8'],
            'is_active' => ['boolean'],
        ];
    }
}
