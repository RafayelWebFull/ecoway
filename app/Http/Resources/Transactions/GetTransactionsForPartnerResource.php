<?php

namespace App\Http\Resources\Transactions;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetTransactionsForPartnerResource extends JsonResource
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
            'sender_ssid' => $this->userIdFrom->ssid,
            'sender_name' => $this->userIdFrom->name,
            'receiver_ssid' => $this->userIdTo->ssid,
            'receiver_name' => $this->userIdTo->name,
            'amount' => $this->amount,
            'description' => $this->description,
            'type' => $this->type,
            'wallet_type' => $this->wallet_type,
            'currency_type' => $this->currency_type,
            'date' => $this->created_at,
            'bonus_type' => $this->bonus_type,
        ];
    }
}
