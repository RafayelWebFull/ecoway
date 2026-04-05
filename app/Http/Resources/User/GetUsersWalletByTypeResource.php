<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetUsersWalletByTypeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $wallet = $this->wallet->first();
        return [
            'id' => $this->id,
            'ssid' => $this->ssid,
            'name' => $this->name,
            'is_priority' => $this->is_priority,
            'is_blocked_for_priority' => $this->is_blocked_for_priority,
            'wallet_id' => $wallet->id,
            'amount' => $wallet->amount,
            'type' => $wallet->type,
        ];
    }
}
