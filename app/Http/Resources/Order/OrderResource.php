<?php

namespace App\Http\Resources\Order;

use App\Enums\OrderRecipientEnum;
use App\Enums\PaymentMethodEnum;
use App\Enums\TransactionCurrencyTypeEnum;
use App\Traits\RoundsFloats;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class OrderResource extends JsonResource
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
            'id' => $this->id,
            'user_id' => $this->user_id,
            'shipping_amount' => $this->roundValues($this->shipping_amount),
            'shipping_owing_amount' => $this->roundValues($this->shipping_owing_amount),
            'shipping_payment_method' => $this->shipping_payment_method == PaymentMethodEnum::E_WALLET->value ?
                PaymentMethodEnum::E_WALLET->getLabel(PaymentMethodEnum::E_WALLET)
                : PaymentMethodEnum::CASH->getLabel(PaymentMethodEnum::CASH),
            'order_amount' => $this->order_payment_currency_type === TransactionCurrencyTypeEnum::CU->value ? $this->roundValues($this->order_amount)
                : $this->roundValues($this->order_amount_gft),
            'order_amount_cu' => $this->roundValues(($this->order_amount)),
            'order_amount_gft' => $this->roundValues($this->order_amount_gft),
            'order_owing_amount' => $this->roundValues($this->order_owing_amount),
            'order_payment_method' => $this->order_payment_method == PaymentMethodEnum::E_WALLET->value ?
                PaymentMethodEnum::E_WALLET->getLabel(PaymentMethodEnum::E_WALLET)
                : PaymentMethodEnum::CASH->getLabel(PaymentMethodEnum::CASH),
            'point' => $this->roundValues($this->point),
            'notify_me' => $this->notify_me,
            'recipient' => $this->recipient == OrderRecipientEnum::PARTNER->value ?
                OrderRecipientEnum::PARTNER->getLabel(OrderRecipientEnum::PARTNER)
                : OrderRecipientEnum::CLIENT->getLabel(OrderRecipientEnum::CLIENT),
            'is_cancellable' => isCancellable($this->created_at),
            'is_main_for_combine' => isMainForCombine($this->combinedOrder, $this->id),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
