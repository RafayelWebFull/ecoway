<?php

namespace App\Http\Resources\LocalCountryResource;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class LocalCountryRegionResource extends JsonResource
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
            'local_country_id' => $this->local_country_id,
            'name' => $this->name,
            'code' => $this->code,
        ];
    }
}
