<?php

namespace App\Http\Requests\User;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetChildrenGroupByRankRequest extends FormRequest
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
            'local_country_region_id' => ['integer', Rule::exists('local_country_regions', 'id')],
            'local_country_id' => ['integer', Rule::exists('local_countries', 'id')],
            'rank_id' => ['integer', Rule::exists('ranks', 'id')],
            'name' => ['min:3'],
        ];
    }
}
