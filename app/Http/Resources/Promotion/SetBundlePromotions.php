<?php

namespace App\Http\Resources\Promotion;

use App\Enums\TransactionCurrencyTypeEnum;
use App\Traits\AuthenticatableResourceHelper;
use App\Traits\GetLanguageIdTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class SetBundlePromotions extends JsonResource
{
    use GetLanguageIdTrait, AuthenticatableResourceHelper;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $languageId = $this->getLanguageId($request->input('language_code'));
        $countryId = $this->getUserCountryId($request);

        return [
            'promotion_id' => $this->id,
            'image_url' => url($this->files?->name),
            'banner_title' => optional(
                $this->translations->where('language_id', $languageId)->first()
            )->description,
            'total_cu' => $this->total_original_cu,
            'total_egp' => convertSiteCurrencyToEGP( TransactionCurrencyTypeEnum::CU->label(),
                $countryId,
                $this->total_original_cu
            ),
            'total_pv' => $this->total_original_pv,
            'total_discounted_pv' => round($this->total_discounted_pv, 2),
            'total_discounted_cu' => round($this->total_discounted_cu, 2),
            'total_discounted_egp' => round(convertSiteCurrencyToEGP(
                TransactionCurrencyTypeEnum::CU->label(),
                $countryId,
                $this->total_discounted_cu
            ), 2),
            'converted_currency_code' => getConvertedCurrencyCode($countryId),
            'currency_code' => TransactionCurrencyTypeEnum::CU->label(),
            'items' => PromotionForProductColorResource::collection($this->products)
        ];
    }
}
