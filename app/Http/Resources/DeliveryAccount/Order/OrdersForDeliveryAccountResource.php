<?php

namespace App\Http\Resources\DeliveryAccount\Order;

use App\Enums\WithdrawRequestTypeEnum;
use App\Traits\HasCompletedDeliveryRequestTrait;
use App\Traits\RoundsFloats;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class OrdersForDeliveryAccountResource extends JsonResource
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
            'id' => $this->id,
            'delivery_id' => $this->delivery_id,
            'delivery_name' => $this->delivery?->name,
            'combined_order_id' => $this->combined_order_id,
            'withdraw_request_id' => $this->withdraw_request_id,
            'total_fee' => $this->roundValues(((float) $this->order_owing_amount)),
            'paid_by_payer' => $this->roundValues(getOwingDeliveryFee($this)),
            'paid_by_website' => $this->roundValues(getDeliveryPaidByWebsite($this)),
            'delivery_fee' => $this->roundValues(getDeliveryPaidByWebsite($this)),
            'order_fee' => $this->roundValues(((float) $this->order_owing_amount)),
            'name' => $this->setting?->name,
            'order_status' => $this->status,
            'payment_status' => $this->getPaymentStatus(),
            'date_time' => $this->created_at,
            'notify_me' => $this->notify_me,
            'receipt_date' => $this->statusChangeHistory->first()?->created_at,
            'currency' => $this->currency,
            'recipient' => $this->recipient,
            'partner_name' => $this->user?->name,
            'partner_ssid' => $this->user?->ssid,
            'recipient_name' => $this->setting?->name,
            'region' => $this->setting->localRegion?->name,
            'is_completed_request' => $this->isCompletedRequestFor(WithdrawRequestTypeEnum::FOR_DELIVERY->value, 'payDeliveryFeeRequest'),
            'is_paid_by_receiver_wallet' => $this->is_paid_by_receiver_wallet,
            'is_main_for_combine' => isMainForCombine($this->combinedOrder, $this->id),
        ];
    }
}
