<?php

namespace App\Http\Resources\Transactions;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetTransactionsForAdminResource extends JsonResource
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
            'sender_ssid' => $this->userIdFrom?->ssid,
            'sender_name' => $this->userIdFrom?->name,
            'sender_balance' => $this->walletIdFrom?->amount,
            'receiver_ssid' => $this->userIdTo?->ssid,
            'receiver_name' => $this->userIdTo?->name,
            'receiver_balance' => $this->walletIdTo?->amount,
            'amount' => $this->amount,
            'description' => $this->description,
            'date' => $this->created_at,
            'currency' => $this->currency_type,
        ];
    }
}
