<?php

namespace App\Http\Resources\Product;

use App\Enums\TransactionCurrencyTypeEnum;
use App\Traits\AuthenticatableResourceHelper;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class FilterProductResource extends JsonResource
{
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
            'converted_price' => $countryId
                ? convertSiteCurrencyToEGP(TransactionCurrencyTypeEnum::CU->label(), $countryId, $this->price_cu)
                : null,
            'converted_currency_code' => $currencyCode
                ? getConvertedCurrencyCode($currencyCode)
                : null,
            'point' => $this->point,
            'slug' => $this->slug,
            'translation' => ProductTranslationResource::collection($this->translations),
            'product_colors' => ProductColorResource::collection($this->colors),
        ];
    }
}
