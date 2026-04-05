<?php

namespace App\Http\Resources\Wallet;

use App\Enums\WalletTypeNameEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetWalletResource extends JsonResource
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
            'user_id' => $this->user_id,
            'site_currency_id' => $this->site_currency_id,
            'name' => $this->name,
            'type' => $this->type,
            'type_name' => WalletTypeNameEnum::from($this->name)->label(),
            'amount' => $this->amount,
            'pin_code' => $this->pin_code,
            'is_active' => $this->is_active,
        ];
    }
}
