<?php

namespace App\Http\Requests\User;

use App\Enums\PriorityUserSocialEnum;
use App\Enums\RoleEnum;
use App\Enums\StatusEnum;
use App\Enums\UserActivityEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetUsersForAdminRequest extends FormRequest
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
            'search_partner_name_or_ssid' => ['string', 'min:3'],
            'search_mentor_name_or_ssid' => ['string', 'min:3'],
            'local_country_id' => [Rule::exists('local_countries', 'id')],
            'local_country_region_id' => [Rule::exists('local_country_regions', 'id')],
            'created_at' => ['date_format:Y-m-d'],
            'rank_id' => [Rule::exists('ranks', 'id')],
            'role_id' => [Rule::in(array_column(RoleEnum::cases(), 'value'))],
            'email' => ['string'],
            'status' => [Rule::in(array_column(UserActivityEnum::cases(), 'value'))],
            'social_media' => [Rule::in(array_column(PriorityUserSocialEnum::cases(), 'value'))],
            'nick_name' => ['string'],
            'link' => ['string'],
            'phone_number' => ['string'],
            'rank_more_than_zero' => ['boolean'],
            'role_more_than_zero' => ['boolean'],
            'is_priority' => ['boolean'],
            'is_active' => ['boolean'],
            'is_blocked' => ['boolean'],
        ];
    }
}
