<?php

namespace App\Http\Requests\Admin\Banner;

use App\Enums\BannerTypeEnum;
use App\Rules\BannerCountValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BannerRequest extends FormRequest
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
        $banners = $this->input('banner', []);
        $rules = [
            'banner' => ['array', 'min:1'],
            'banner.*.banner_id' => ['integer', Rule::exists('banners', 'id')],
            'banner.*.type' => ['required', Rule::in(array_column(BannerTypeEnum::cases(), 'value'))],
            'banner.*.file' => ['image', 'mimes:jpeg,jpg,bmp,png,webp', 'max:5120'],
            'banner.*.priority_status' => ['integer'],
            'deleted_banner' => ['array'],
            'deleted_banner.*' => ['integer', Rule::exists('banners', 'id')],
        ];

        foreach ($banners as $key => $value) {
            $rules["banner.$key.file"][] = Rule::requiredIf(! isset($value['banner_id']));
            $rules["banner.$key"][] = new BannerCountValidationRule($banners);
        }

        return $rules;
    }
}
