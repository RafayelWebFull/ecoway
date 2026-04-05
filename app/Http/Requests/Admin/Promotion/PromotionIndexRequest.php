<?php

namespace App\Http\Requests\Admin\Promotion;

use Illuminate\Foundation\Http\FormRequest;
use App\Enums\PromotionTypeEnum;
use Illuminate\Validation\Rule;

final class PromotionIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['nullable', 'integer', 'in:' . implode(',', array_column(PromotionTypeEnum::cases(), 'value'))],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'product' => ['nullable', 'string', 'max:255'], // product name or code
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'language_code' => ['required', 'string', Rule::exists('languages', 'locale')]
        ];
    }
}
