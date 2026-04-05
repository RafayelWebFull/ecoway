<?php

namespace App\Http\Resources\Admin\Courier;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Crypt;

final class CourierResource extends JsonResource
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
            'name' => $this->name,
            'phone_number' => $this->phone_number,
            'email' => $this->email,
            'local_region_id' => $this->settings->localRegion?->id,
            'local_region' => $this->settings->localRegion?->name,
            'local_country_id' => $this->settings->localCountry?->id,
            'local_country' => $this->settings->localCountry?->name,
            'is_active' => ! ($this->is_blocked),
            'password' => $this->details->where('key', 'password')->first()->value,
            'finance_password' => $this->details->where('key', 'finance_password')->first()->value,
        ];
    }
}
