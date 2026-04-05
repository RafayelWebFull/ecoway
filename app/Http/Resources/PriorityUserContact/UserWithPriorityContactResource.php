<?php

namespace App\Http\Resources\PriorityUserContact;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserWithPriorityContactResource extends JsonResource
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
            'profile_image' => url($this->files->where('folder', config('storageFolder.user_profile'))->first()?->name),
            'email' => $this->email,
            'name' => $this->name,
            'phone_number' => $this->phone_number,
            'local_country_region_id' => $this->settings->localRegion?->id,
            'local_country_region' => $this->settings->localRegion?->name,
            'is_priority' => $this->is_priority,
            'is_blocked_for_priority' => $this->is_blocked_for_priority,
            'priority_contact_request' => PriorityContactRequestResource::collection($this->priorityContactRequest),
        ];
    }
}
