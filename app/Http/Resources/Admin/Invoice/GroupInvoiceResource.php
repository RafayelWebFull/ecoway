<?php

namespace App\Http\Resources\Admin\Invoice;

use App\Enums\TransactionCurrencyTypeEnum;
use App\Traits\RoundsFloats;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GroupInvoiceResource extends JsonResource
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
            'type' => $this->type,
            'order_number' => $this->combinedOrder?->id,
            'user_ssid' => $this->combinedOrder?->user->ssid,
            'user_name' => $this->combinedOrder?->receiver_name ?: $this->combinedOrder?->user->name,
            'contact_number' => convertToEasternArabic($this->combinedOrder?->phone_number),
            'address' => $this->combinedOrder?->address,
            'more_information' => $this->combinedOrder?->info,
            'invoices' => $this->invoices->pluck('order_id')->toArray(),
            'total_cu' => $this->roundValues($this->combinedOrder?->orders->sum('order_amount')),
            'total_gft' => $this->roundValues($this->combinedOrder?->orders->sum('order_amount_gft')),
            'total' => convertSiteCurrencyToEGP(
                TransactionCurrencyTypeEnum::CU->label(),
                $this->combinedOrder?->local_country_id,
                $this->roundValues(
                    $this->combinedOrder?->orders->sum('order_owing_amount') + getLeftToPayForCombinedOrderShipping($this->combinedOrder)
                )
            ),
            'total_to_pay' => convertToEasternArabic(
                convertSiteCurrencyToEGP(
                    TransactionCurrencyTypeEnum::CU->label(),
                    $this->combinedOrder?->local_country_id,
                    $this->roundValues(
                        $this->combinedOrder?->orders->sum('order_owing_amount') + getLeftToPayForCombinedOrderShipping($this->combinedOrder)
                    )
                )
            ),
            'is_by_branch' => $this->combinedOrder?->orders->contains(function ($order) {
                return ! is_null($order->warehouse_id);
            }),
            'is_paid_by_receiver_wallet' => (bool) $this->combinedOrder?->is_paid_by_receiver_wallet,
            'is_paid_for_delivery' => (bool) $this->combinedOrder?->is_paid_for_delivery,
        ];
    }
}
