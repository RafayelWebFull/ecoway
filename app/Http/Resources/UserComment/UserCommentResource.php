<?php

namespace App\Http\Resources\UserComment;

use App\Enums\RoleEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class UserCommentResource extends JsonResource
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
            'user_id' => $this->user->id,
            'user_ssid' => $this->user->ssid,
            'user_name' => $this->user->name,
            'commentator_id' => $this->commentator->id,
            'commentator_ssid' => $this->commentator->ssid,
            'commentator_name' => $this->commentator->name,
            'commentator_role' => $this->commentator->getRole(),
            'characteristic' => $this->characteristic,
            'date' => $this->created_at,
            'comment' => $this->comment,
        ];
    }
}
