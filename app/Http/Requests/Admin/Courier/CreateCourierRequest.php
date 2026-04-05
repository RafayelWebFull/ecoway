<?php

namespace App\Http\Requests\Admin\Courier;

use App\Rules\PhoneNumberValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CreateCourierRequest extends FormRequest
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
            'name' => ['required', 'string'],
            'email' => ['required', 'email', Rule::unique('users', 'email')],
            'phone_number' => ['required', new PhoneNumberValidationRule()],
            'local_country_id' => ['required', Rule::exists('local_countries', 'id')],
            'local_country_region_id' => ['required', Rule::exists('local_country_regions', 'id')],
            'password' => ['required', 'min:8'],
            'finance_password' => ['required', 'min:8'],
        ];
    }
}
