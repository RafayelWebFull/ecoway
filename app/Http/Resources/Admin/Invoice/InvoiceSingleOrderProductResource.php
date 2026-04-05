<?php

namespace App\Http\Resources\Admin\Invoice;

use App\Enums\TransactionCurrencyTypeEnum;
use App\Http\Resources\Product\FileResource;
use App\Http\Resources\Product\ProductColorTranslationResource;
use App\Traits\RoundsFloats;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class InvoiceSingleOrderProductResource extends JsonResource
{
    use RoundsFloats;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'product_color_id' => $this->productColor->id,
            'color_code' => $this->productColor->code,
            'product_name' => $this->productColor->product->translations->first()->name ?? ' ',
            'total_point' => $this->point,
            'point' => $this->roundValues($this->point / $this->quantity),
            'price' => ((int) $this->order->order_payment_currency_type === TransactionCurrencyTypeEnum::CU->value || (int) $this->order->order_payment_currency_type === TransactionCurrencyTypeEnum::EXTERNAL->value) ?
                $this->price_cu :
                $this->price_gft,
            'converted_price' => calculateProductPrice($this->order, $this->price_cu, $this->price_gft),
            'price_cu' => $this->price_cu,
            'price_gft' => $this->price_gft,
            'quantity' => $this->quantity,
            'translations' => ProductColorTranslationResource::collection($this->productColor->translations ?? []),
        ];
    }
}
