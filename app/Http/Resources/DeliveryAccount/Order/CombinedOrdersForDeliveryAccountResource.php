<?php

namespace App\Http\Resources\DeliveryAccount\Order;

use App\Enums\PaymentStatus;
use App\Enums\WithdrawRequestTypeEnum;
use App\Traits\HasCompletedDeliveryRequestTrait;
use App\Traits\RoundsFloats;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class CombinedOrdersForDeliveryAccountResource extends JsonResource
{
    use RoundsFloats, HasCompletedDeliveryRequestTrait;
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'combined_order_number' => $this->id,
            'main_order_id' => $this->main_order_id,
            'date' => $this->created_at,
            'order_numbers' => $this->orders->pluck('id')->toArray(),
            'receipt_date' => $this->mainOrder->statusChangeHistory->first()?->created_at,
            'region' => $this->mainOrder->setting->localRegion?->name,
            'currency' => $this->currency,
            'total_fee' => $this->roundValues(((float) $this->mainOrder->order_owing_amount)),
            'paid_by_payer' => $this->roundValues(getOwingDeliveryFee($this->mainOrder)),
            'paid_by_website' => $this->roundValues(getDeliveryPaidByWebsite($this->mainOrder)),
            'delivery_fee' => $this->roundValues(getDeliveryPaidByWebsite($this->mainOrder)),
            'order_fee' => $this->roundValues(((float) $this->mainOrder->order_owing_amount)),
            'is_completed_request' => $this->isCompletedRequestFor(WithdrawRequestTypeEnum::FOR_DELIVERY->value, 'mainOrder.payDeliveryFeeRequest'),
            'order_status' => $this->mainOrder->status,
            'payment_status' => $this->getCombinedOrderPaymentStatus($this->mainOrder),
            'is_cancellable' => isCancellable($this->mainOrder->created_at),
        ];
    }

    public function getCombinedOrderPaymentStatus(object $mainOrder): int {
        if ($this->isCompletedRequestFor(WithdrawRequestTypeEnum::FOR_ORDER->value, 'mainOrder.payDeliveryFeeRequest')) {
            return PaymentStatus::PAID->value;
        }

        return ((int) $mainOrder->order_owing_amount === 0)
            ? PaymentStatus::PAID->value
            : PaymentStatus::NOT_PAID->value;
    }
}
