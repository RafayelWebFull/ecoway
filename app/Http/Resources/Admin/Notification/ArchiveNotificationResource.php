<?php

namespace App\Http\Resources\Admin\Notification;

use App\Enums\NewNotificationTypeEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ArchiveNotificationResource extends JsonResource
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
            'created_at' => $this->created_at,
            'text' => $this->translations[0]->translation ?? '',
            'sent_to' => $this->notificationReceivers,
        ];
    }
}
