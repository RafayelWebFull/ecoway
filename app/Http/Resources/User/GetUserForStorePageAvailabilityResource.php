<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetUserForStorePageAvailabilityResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $this->user;
        return [
            'id' => $user->id,
            'ssid' => $user->ssid,
            'name' => $user->name,
            'profile_image' => url($user->files->where('folder', config('storageFolder.user_profile'))->first()?->name),
        ];
    }
}
