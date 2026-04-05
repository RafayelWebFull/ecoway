<?php

namespace App\Http\Resources\User;

use App\Enums\UserActivityEnum;
use App\Enums\UserSourceEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class UsersInNewPeriodForPartnerResource extends JsonResource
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
            'mentor' => $this->parent_name,
            'phone_number' => $this->phone_number,
            'level' => $this->level,
            'activity' => $this->activity,
            'source' => $this->source,
        ];
    }
}
