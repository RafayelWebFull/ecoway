<?php

namespace App\Http\Resources\Promotion;

use App\Enums\TransactionCurrencyTypeEnum;
use App\Http\Resources\Product\FileResource;
use App\Traits\AuthenticatableResourceHelper;
use App\Traits\GetLanguageIdTrait;
use App\Traits\UserProductColorAvailabilityTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PromotionForProductColorResource extends JsonResource
{
    use UserProductColorAvailabilityTrait;
    use AuthenticatableResourceHelper;
    use GetLanguageIdTrait;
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
            'promotion_id' => $this->promotion_id,
            'product_colors_id' => $this->product_colors_id,
            'valid_date' => $this->promotion?->end_date,
            'discounted_price' => $this->discounted_price,
            'discounted_point' => $this->discounted_point,
            'discount_percent' => $this->discount_percent,
            'discounted_converted_price' => convertSiteCurrencyToEGP(
                TransactionCurrencyTypeEnum::CU->label(),
                $countryId,
                $this->discounted_price
            ),
            'type' => $this->promotion?->type,
            'product_id' => $this->productColor->product->id,
            'price_cu' => $this->productColor->product->price_cu,
            'price_gft' => $this->productColor->product->price_gft,
            'point' => $this->productColor->product->point,
            'converted_price' => $countryId
                ? convertSiteCurrencyToEGP(TransactionCurrencyTypeEnum::CU->label(), $countryId, $this->productColor->product->price_cu)
                : null,
            'converted_currency_code' => $currencyCode
                ? getConvertedCurrencyCode($currencyCode)
                : null,
            'color_code' => $this->productColor->color_code,
            'product_color_name' => $this->productColor->translations->first()?->color_name,
            'product_name' => $this->productColor->product->translations->first()?->name,
            'code' => $this->productColor->product->code,
            'available_quantity' => $this->getAvailableQuantity($this->productColor->id)->quantity ?? $this->productColor->available_quantity,
            'stock_quantity' => $this->productColor->stocks->first()->count ?? 0,
            'is_available' => $this->productColor->is_available,
            'slug' => $this->productColor->product->slug,
            'files' => FileResource::collection($this->productColor->files),
        ];
    }
}
