<?php

namespace App\Http\Requests\User;

use App\Enums\UserActivityEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetUserQualificationRequest extends FormRequest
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
            'pv_from' => ['integer', 'gte:0'],
            'pv_to' => ['integer', 'gte:0'],
            'pgv_from' => ['integer', 'gte:0'],
            'pgv_to' => ['integer', 'gte:0'],
            'tgv_from' => ['integer', 'gte:0'],
            'tgv_to' => ['integer', 'gte:0'],
            'activity' => ['integer', Rule::in(array_column(UserActivityEnum::cases(), 'value'))],
            'per_page' => ['integer', 'gte:0'],
            'page' => ['integer', 'gte:0'],
        ];
    }
}
