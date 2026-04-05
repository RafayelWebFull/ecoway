<?php

namespace App\Http\Requests\User;

use App\Enums\UserActivityEnum;
use App\Enums\UserSourceEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetUsersInNewPeriodForPartnerRequest extends FormRequest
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
            'level' => ['integer', 'gt:0'],
            'activity' => ['integer', Rule::in(array_column(UserActivityEnum::cases(), 'value'))],
            'source' => ['integer', Rule::in(array_column(UserSourceEnum::cases(), 'value'))],
            'per_page' => ['integer'],
        ];
    }
}
