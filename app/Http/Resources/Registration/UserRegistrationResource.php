<?php

namespace App\Http\Resources\Registration;

use App\Enums\UserSourceEnum;
use Illuminate\Http\Resources\Json\JsonResource;

final class UserRegistrationResource extends JsonResource
{

    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'ssid' => $this->ssid,
            'parent_ssid' => $this->parent_ssid,
            'name' => $this->name,
            'phone_number' => $this->phone_number,
            'rank_id' => $this->rank_id,
            'source' => UserSourceEnum::from($this->source)->label(),
            'is_blocked' => $this->is_blocked,
            'email' => $this->email,
            'birthdate' => $this->settings->birthdate,
            'document_number' => $this->settings->document_number,
            'address' => $this->settings->address,
            'address2' => $this->settings->address2,
            'local_country_id' => $this->settings->local_country_id,
            'document_type' => $this->settings->document_type,
            'local_country_region_id' => $this->settings->local_country_region_id,
        ];
    }
}
