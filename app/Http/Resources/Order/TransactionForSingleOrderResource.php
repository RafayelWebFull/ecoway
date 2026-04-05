<?php

namespace App\Http\Resources\Order;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class TransactionForSingleOrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'currency_type' => $this->currency_type,
            'wallet_type' => $this->wallet_type,
            'order_payment_for_type' => $this->order_payment_for_type,
            'amount' => $this->amount,
        ];
    }
}
