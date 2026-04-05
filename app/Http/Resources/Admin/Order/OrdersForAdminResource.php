<?php

namespace App\Http\Resources\Admin\Order;

use App\Enums\TransactionCurrencyTypeEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class OrdersForAdminResource extends JsonResource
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
            'combined_order_id' => $this->combined_order_id,
            'original_amount' => $this->original_amount,
            'original_point' => $this->original_point,
            'warehouse_ssid' => $this->warehouse?->ssid ?? null,
            'warehouse_name' => $this->warehouse?->name ?? null,
            'amount' => $this->order_payment_currency_type === TransactionCurrencyTypeEnum::GFT->value ? $this->order_amount_gft : $this->order_amount,
            'point' => $this->point,
            'name' => $this->setting?->name,
            'status' => $this->status,
            'date_time' => $this->created_at,
            'notify_me' => $this->notify_me,
            'currency' => $this->currency,
            'recipient' => $this->recipient,
            'partner_name' => $this->user?->name,
            'partner_ssid' => $this->user?->ssid,
            'recipient_name' => $this->setting?->name,
            'is_priority' => $this->user?->is_priority,
            'is_blocked_for_priority' => $this->user?->is_blocked_for_priority,
            'is_cancellable' => isCancellable($this->created_at),
            'included_item_count' => $this->included_item_count ?? null,
            'is_available_invoice' => $this->is_available_invoice,
            'is_main_for_combine' => isMainForCombine($this->combinedOrder, $this->id),
        ];
    }
}
