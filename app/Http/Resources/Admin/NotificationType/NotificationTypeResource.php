<?php

namespace App\Http\Resources\Admin\NotificationType;

use App\Enums\NotificationTypeEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class NotificationTypeResource extends JsonResource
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
            'type' => $this->type,
            'is_active' => $this->is_active,
            'name' => NotificationTypeEnum::from($this->type)->label(),
            'text' => $this->translations,
        ];
    }
}
