<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetUserByIdResource extends JsonResource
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
            'email' => $this->email,
            'name' => $this->name,
            'profile_image' => url($this->files->where('folder', config('storageFolder.user_profile'))
                ->first()?->name),
            'document_image' => url($this->files->where('folder', config('storageFolder.user_document'))
                ->first()?->name),
            'phone_number' => $this->phone_number,
            'birthdate' => $this->settings->birthdate,
            'document_number' => $this->settings->document_number,
            'address' => $this->settings->address,
            'address2' => $this->settings->address2,
            'local_country_id' => $this->settings->localCountry?->id,
            'local_country' => $this->settings->localCountry?->name,
            'nationality_id' => $this->settings->nationality?->id,
            'nationality' => $this->settings->nationality?->name,
            'document_type' => $this->settings->document_type,
            'local_country_region_id' => $this->settings->localRegion?->id,
            'local_region' => $this->settings->localRegion?->name,
            'registered_by_name' => $this->registeredBy?->name,
            'registered_by_ssid' => $this->registeredBy?->ssid,
            'register_date' => $this->created_at,
            'role' => $this->getRole(),
            'is_priority' => $this->is_priority,
            'is_blocked_for_priority' => $this->is_blocked_for_priority,
        ];
    }
}
