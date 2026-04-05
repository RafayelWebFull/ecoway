<?php

namespace App\Http\Resources\Admin\Notification;

use App\Http\Resources\User\UserProfileResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetNotificationForPartnerResource extends JsonResource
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
            'user_id' => $this->sender_id,
            'is_read' => $this->is_read,
            'text' => $this->translations[0]->translation ?? '',
            'created_at' => $this->created_at,
            'user' => UserProfileResource::make($this->sender),
        ];
    }
}
