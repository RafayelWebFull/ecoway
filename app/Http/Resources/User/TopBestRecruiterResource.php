<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class TopBestRecruiterResource extends JsonResource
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
            'is_priority' => $this->is_priority,
            'is_blocked_for_priority' => $this->is_blocked_for_priority,
            'region' => $this->region_name,
            'direct_children_count' => $this->direct_children_count,
            'profile_image' => url($this->profile_image),
        ];
    }
}
