<?php

namespace App\Http\Resources\UpdateProfileRequest;

use App\Http\Resources\User\UserProfileResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class UpdateProfileRequestResource extends JsonResource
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
            'user_id' => $this->user_id,
            'local_country' => $this->localCountry->name,
            'local_country_id' => $this->local_country_id,
            'local_region' => $this->localRegion->name,
            'local_country_region_id' => $this->local_country_region_id,
            'nationality' => $this->nationality->name,
            'nationality_id' => $this->nationality_id,
            'name' => $this->name,
            'email' => $this->email,
            'phone_number' => $this->phone_number,
            'document_type' => $this->document_type,
            'document_number' => $this->document_number,
            'document_image' => url($this->file?->name ?? $this->fileName),
            'birthdate' => $this->birthdate,
            'address' => $this->address,
            'address2' => $this->address2,
            'status' => $this->status,
        ];
    }
}
