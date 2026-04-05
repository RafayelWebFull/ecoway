<?php

namespace App\Http\Resources\User;

use App\Enums\Rank\RanksEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetUserMentorsResource extends JsonResource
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
            'rank_id' => $this->rank_id,
            'rank' => RanksEnum::from($this->rank_id)->label(),
            'level' => $this->level,
            'profile_image' => url($this->profile_image),
        ];
    }
}
