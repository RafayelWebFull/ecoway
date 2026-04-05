<?php

namespace App\Http\Requests\Admin\Page;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateForFooterRequest extends FormRequest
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
            'pages' => ['required', 'array'],
            'pages.*.id' => ['required', 'integer', Rule::exists('pages', 'id')],
            'pages.*.is_in_footer' => ['required', 'boolean'],
        ];
    }
}
