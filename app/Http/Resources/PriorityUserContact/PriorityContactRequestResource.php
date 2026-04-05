<?php

namespace App\Http\Resources\PriorityUserContact;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PriorityContactRequestResource extends JsonResource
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
            'type' => $this->type,
            'sub_type' => $this->sub_type,
            'nick_name' => $this->nick_name,
            'contact' => $this->contact,
            'status' => $this->status,
        ];
    }
}
