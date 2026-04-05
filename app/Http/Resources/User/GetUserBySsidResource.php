<?php

namespace App\Http\Resources\User;

use App\Http\Resources\Wallet\GetWalletResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetUserBySsidResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'wallet' => GetWalletResource::collection($this->wallet)
        ];
    }
}
