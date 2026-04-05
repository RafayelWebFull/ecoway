<?php

namespace App\Http\Resources\Product;

use App\Enums\TransactionCurrencyTypeEnum;
use App\Traits\AuthenticatableResourceHelper;
use App\Traits\UserProductColorAvailabilityTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class SinglePageResource extends JsonResource
{
    use UserProductColorAvailabilityTrait;
    use AuthenticatableResourceHelper;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $countryId = $this->getUserCountryId($request);
        $currencyCode = $this->getUserCurrency($request);
        return [
            'id' => $this->id,
            'price_cu' => $this->price_cu,
            'price_gft' => $this->price_gft,
            'point' => $this->point,
            'slug' => $this->slug,
            'converted_price' => $countryId
                ? convertSiteCurrencyToEGP(TransactionCurrencyTypeEnum::CU->label(), $countryId, $this->price_cu)
                : null,
            'converted_currency_code' => $currencyCode
                ? getConvertedCurrencyCode($currencyCode)
                : null,
            'brand_id' => $this->brand_id,
            'brand_name' => $this->brand_name,
            'available_quantity' => $this->getAvailableQuantity($this->id)->quantity ?? $this->available_quantity,
            'available_gft_quantity' => $this->getAvailableQuantity($this->id)->gft_quantity ?? $this->available_gft,
            'is_available' => $this->is_available,
            'translations' => ProductTranslationResource::collection($this->translations),
            'colors' => ProductColorResource::collection($this->colors),
            'specific_color' => ProductColorResource::make($this->specific_color),
            'related_products' => ProductColorResource::collection($this->relatedProducts),
        ];
    }
}
