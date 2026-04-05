<?php

namespace App\Http\Requests\Bonus;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetListOfBonusesRequest extends FormRequest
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
            'period_id' => ['integer', Rule::exists('periods', 'id')],
            'per_page' => ['integer'],
            'page' => ['integer'],
        ];
    }
}
