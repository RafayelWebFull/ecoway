<?php

namespace App\Http\Requests\Admin\Page;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetPagesRequest extends FormRequest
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
            'language_code' => ['string', Rule::exists('languages', 'locale')],
            'name' => ['string', 'min:3'],
            'per_page' => ['integer'],
            'page' => ['integer'],
        ];
    }
}
