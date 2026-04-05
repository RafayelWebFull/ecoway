<?php

namespace App\Http\Requests\Brand;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdatePriorityStatusRequest extends FormRequest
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
            'priority_statuses' => ['required', 'array', 'min:1'],
            'priority_statuses.*.brand_id' => ['required', 'integer', Rule::exists('brands', 'id')],
            'priority_statuses.*.priority_status' => ['required', 'integer', 'distinct'],
        ];
    }
}
