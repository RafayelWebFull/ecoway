<?php

namespace App\Http\Resources\CombinedOrder;

use App\Enums\TransactionCurrencyTypeEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class OrderForCombineResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'order_number' => $this->id,
            'user_name' => $this->user?->name,
            'user_ssid' => $this->user?->ssid,
            'paid_for_order' => $this->order_amount - $this->order_owing_amount,
            'paid_for_shipping' => $this->shipping_amount - $this->shipping_owing_amount,
            'amount_cu' => $this->order_amount,
            'amount_gft' => $this->order_amount_gft,
            'left_to_pay_for_order' => $this->order_owing_amount,
            'left_to_pay_for_shipping' => $this->shipping_owing_amount,
            'order_payment_currency' => TransactionCurrencyTypeEnum::from($this->order_payment_currency_type)->label(),
            'shipping_payment_currency' => TransactionCurrencyTypeEnum::from($this->shipping_payment_currency_type)->label(),
            'point' => $this->point,
        ];
    }
}
