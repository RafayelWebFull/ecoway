<?php

namespace App\Http\Resources\Product;

use App\Enums\TransactionCurrencyTypeEnum;
use App\Http\Resources\Promotion\PromotionForProductColorResource;
use App\Traits\AuthenticatableResourceHelper;
use App\Traits\UserProductColorAvailabilityTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ProductColorResource extends JsonResource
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
            'product_id' => $this->product_id,
            'price_cu' => $this->product->price_cu,
            'price_gft' => $this->product->price_gft,
            'point' => $this->product->point,
            'converted_price' => $countryId
                ? convertSiteCurrencyToEGP(TransactionCurrencyTypeEnum::CU->label(), $countryId, $this->product->price_cu)
                : null,
            'converted_currency_code' => $currencyCode
                ? getConvertedCurrencyCode($currencyCode)
                : null,
            'slug' => $this->product->slug,
            'product_translations' => ProductTranslationResource::collection($this->product->translations),
            'id' => $this->id,
            'color_code' => $this->color_code,
            'code' => $this->code,
            'available_quantity' => $this->getAvailableQuantity($this->id)->quantity ?? $this->available_quantity,
            'stock_quantity' => $this->stocks->first()->count ?? 0,
            'is_priority_color' => $this->is_priority_color,
            'available_gft' => $this->getAvailableQuantity($this->id)->gft_quantity ?? $this->available_gft,
            'created_by' => $this->creator_name,
            'updated_by' => $this->modifier_name,
            'is_available' => $this->is_available,
            'is_new' => $this->is_new,
            'is_new_color' => $this->is_new_color,
            'is_restocked' => $this->is_restocked,
            'is_bestseller' => $this->is_bestseller,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'files' => FileResource::collection($this->files),
            'translations' => ProductColorTranslationResource::collection($this->translations),
            'promotions' => $this->promotionProducts->first()?->promotion
                ? new PromotionForProductColorResource($this->promotionProducts->first())
                : null
        ];
    }
}
