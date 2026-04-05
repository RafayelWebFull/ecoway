<?php

namespace App\Http\Resources\Admin\Invoice;

use App\Enums\TransactionCurrencyTypeEnum;
use App\Traits\RoundsFloats;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class SingleInvoiceResource extends JsonResource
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
            'order_number' => $this->order->id,
            'type' => $this->type,
            'warehouse_name' => $this->order->warehouse?->name,
            'user_ssid' => $this->user?->ssid,
            'user_name' => $this->order->setting?->name ?? $this->user?->name,
            'contact_number' => formatContactNumber($this->order->setting?->phone_number),
            'address' => formatAddress($this->order->setting),
            'description' => $this->order->setting?->description,
            'date' => formatDateToEasternArabic($this->created_at),
            'working_month' => translateMonth($this->created_at),
            'products' => InvoiceSingleOrderProductResource::collection($this->order->orderLogs ?? []),
            'total_order_amount' => (getCurrencyTypeLabel($this->order->order_payment_currency_type) ===
                TransactionCurrencyTypeEnum::CU->label()) ?
                $this->order->order_amount :
                $this->order->order_amount_gft,
            'converted_total_order_amount' => calculateConvertedOrderAmount($this->order),
            'total_delivery_amount' => $this->order->is_paid_for_delivery ? 0 : $this->order->shipping_amount,
            'converted_total_delivery_amount' => getLeftToPayForShipping($this->order, true),
            'total_point' => $this->order->orderLogs->sum('point'),
            'total_to_pay' => calculateTotalToPay($this->order, [$this, 'roundValues']),
            'currency' => $this->currency,
            'currency_code' => getCurrencyTypeLabel($this->order->order_payment_currency_type),
            'converted_currency_code' => getConvertedCurrencyCode($this->order->setting->localCountry),
            'shipping_owing_amount' =>$this->order->is_paid_for_delivery ? 0 : $this->order->shipping_owing_amount,
            'order_owing_amount' => $this->order->order_owing_amount,
            'is_by_branch' => (bool) $this->order->warehouse,
            'is_paid_for_delivery' => (bool) $this->order->is_paid_for_delivery,
            'shipping_country' => $this->order->setting->localCountry->name,
            'shipping_region' => $this->order->setting->localRegion->name,
            'left_to_pay_for_shipping' => getLeftToPayForShipping($this->order),
        ];
    }
}
