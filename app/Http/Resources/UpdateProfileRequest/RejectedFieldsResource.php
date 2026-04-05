<?php

namespace App\Http\Resources\UpdateProfileRequest;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class RejectedFieldsResource extends JsonResource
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
            'update_profile_request_id' => $this->update_profile_request_id,
            'field' => $this->field,
        ];
    }
}
