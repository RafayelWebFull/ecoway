<?php

namespace App\Http\Requests\User;

use App\Enums\UserTopTypeEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BlockUserForTopRequest extends FormRequest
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
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'top_type' => ['required', Rule::in(array_column(UserTopTypeEnum::cases(), 'value'))],
            'is_block' => ['required', 'boolean'],
        ];

    }
}
