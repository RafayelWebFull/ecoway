<?php

namespace App\Http\Resources\User;

use App\Http\Resources\Wallet\GetWalletResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use function Symfony\Component\Translation\t;

final class PartnerWalletsForAdminResource extends JsonResource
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
            'name' => $this->name,
            'ssid' => $this->ssid,
            'parent_ssid' => $this->parent_ssid,
            'local_country_region_id' => $this->settings->localRegion?->id,
            'local_region' => $this->settings->localRegion?->name,
            'role' => $this->getRole(),
            'is_priority' => $this->is_priority,
            'is_blocked_for_priority' => $this->is_blocked_for_priority,
            'profile_image' => url($this->files->where('folder', config('storageFolder.user_profile'))->first()?->name),
            'wallets' => GetWalletResource::collection($this->wallet),
            'is_wallets_block' => $this->is_wallets_block,
            'rank_id' => $this->rank_id,
        ];
    }
}
