<?php

namespace App\Http\Resources\Admin\Order;

use App\Http\Resources\Order\CombineOrderResource;
use App\Http\Resources\Order\OrderSettingResource;
use App\Http\Resources\Order\OrderTrackingResource;
use App\Http\Resources\Order\SingleOrderProductResource;
use App\Http\Resources\Order\UserProfileForOrderResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class SingleOrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_payment_method' => $this->order_payment_method,
            'order_amount' => $this->order_amount,
            'recipient' => $this->recipient,
            'notify_me' => $this->notify_me,
            'status' => $this->status,
            'paid_for_shipping' => $this->combined_order_id ? 0 : $this->shipping_amount - $this->shipping_owing_amount,
            'paid_for_order' => $this->order_amount - $this->order_owing_amount,
            'shipping_amount' => $this->combined_order_id ? (float) $this->combinedOrder->shipping_amount : (float) $this->shipping_amount,
            'total_amount_for_order' => $this->order_amount,
            'total_amount_for_shipping' => $this->combined_order_id ? (float) $this->combinedOrder->shipping_amount : (float) $this->shipping_amount,
            'left_to_pay_for_shipping' => $this->combined_order_id ? (float) $this->combinedOrder->shipping_amount : (float) $this->shipping_owing_amount,
            'left_to_pay_for_order' => $this->order_owing_amount,
            'created_at' => $this->created_at,
            'is_valid_pay_for_delivery' => $this->is_valid_pay_for_delivery,
            'is_paid_by_admin' => (bool) $this->is_paid_for_delivery,
            'products' => SingleOrderProductResource::collection($this->orderLogs),
            'combine_order' => CombineOrderResource::make($this->combinedOrder),
            'order_tracking' => OrderTrackingResource::collection($this->statusChangeHistory),
            'user' => UserProfileForOrderResource::make($this->user),
            'transactions' => $this->transactions,
            'setting' => OrderSettingResource::make($this->setting),
            'is_cancellable' => isCancellable($this->created_at),
            'is_main_for_combine' => isMainForCombine($this->combinedOrder, $this->id),
        ];
    }
}
