<?php

namespace App\Http\Requests\User;

use App\Enums\UserActivityEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetUserWithChildrenRequest extends FormRequest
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
            'ssid' => ['integer'],
            'name' => ['string'],
            'parent_ssid' => ['string', Rule::exists('users', 'ssid')],
            'phone_number' => ['string'],
            'pv_from' => ['integer', 'gte:0'],
            'pv_to' => ['integer', 'gte:0'],
            'pgv_from' => ['integer', 'gte:0'],
            'pgv_to' => ['integer', 'gte:0'],
            'tgv_from' => ['integer', 'gte:0'],
            'tgv_to' => ['integer', 'gte:0'],
            'rank_id' => ['integer', Rule::exists('ranks', 'id')],
            'activity' => ['integer', Rule::in(array_column(UserActivityEnum::cases(), 'value'))],
            'is_new' => ['bool'],
        ];
    }
}
