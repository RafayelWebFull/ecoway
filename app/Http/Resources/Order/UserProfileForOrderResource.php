<?php

namespace App\Http\Resources\Order;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class UserProfileForOrderResource extends JsonResource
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
            'ssid' => $this->ssid,
            'parent_ssid' => $this->parent?->ssid,
            'parent_name' => $this->parent?->name,
            'is_priority_for_parent' => $this->parent?->is_priority,
            'email' => $this->email,
            'name' => $this->name,
            'phone_number' => $this->phone_number,
            'profile_image' => url($this->files->where('folder', config('storageFolder.user_profile'))->first()?->name),
            'order_count' => $this->orders->count(),
            'is_priority' => $this->is_priority,
            'is_blocked_for_priority' => $this->is_blocked_for_priority,
        ];
    }
}
