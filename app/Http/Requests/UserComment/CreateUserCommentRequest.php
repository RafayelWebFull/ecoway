<?php

namespace App\Http\Requests\UserComment;

use App\Enums\UserCommentCharacteristicEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CreateUserCommentRequest extends FormRequest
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
            'comment' => ['required', 'string'],
            'characteristic' => [
                'required',
                Rule::in(array_map(fn ($enum) => $enum->value, UserCommentCharacteristicEnum::cases())),
            ],
        ];
    }
}
