<?php

namespace App\Http\Requests\LocalCountry;

use App\Models\LocalCountry;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateLocalCountryCurrencyRequest extends FormRequest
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
            'local_country_id' => ['required', Rule::exists(LocalCountry::class, 'id')],
            'currencies' => ['required', 'array'],
            'currencies.*.site_currency_id' => [
                'required',
                Rule::exists('site_currencies', 'id'),
            ],
            'currencies.*.rate' => ['required', 'numeric', 'gte:1'],
        ];
    }
}
