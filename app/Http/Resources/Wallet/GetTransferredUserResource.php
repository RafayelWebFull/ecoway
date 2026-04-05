<?php

namespace App\Http\Resources\Wallet;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetTransferredUserResource extends JsonResource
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
            'ssid' => $this->transferredUser->ssid,
            'name' => $this->transferredUser->name,
            'profile_image' => url($this->transferredUser->files->where('folder', config('storageFolder.user_profile'))->first()?->name),
        ];
    }
}
