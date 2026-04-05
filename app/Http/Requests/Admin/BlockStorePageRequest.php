<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BlockStorePageRequest extends FormRequest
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
            'is_closed' => ['required', 'boolean'],
            'open_for' => ['array'],
            'open_for.*' => [
                'required',
                'integer',
                Rule::exists('user_settings', 'user_id'),
            ],
            'close_for' => ['array'],
            'close_for.*' => [
                'required',
                'integer',
                Rule::exists('user_settings', 'user_id'),
            ],
        ];
    }
}
