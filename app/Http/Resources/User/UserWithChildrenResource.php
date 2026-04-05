<?php

namespace App\Http\Resources\User;

use App\Enums\Rank\RanksEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class UserWithChildrenResource extends JsonResource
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
            'name' => $this->name,
            'ssid' => $this->ssid,
            'parent_ssid' => $this->parent_ssid,
            'pv' => $this->point,
            'pgv' => $this->qualification->pgv,
            'tgv' => $this->qualification->tgv,
            'rank_id' => $this->rank_id,
            'rank' => RanksEnum::from($this->rank_id)->label(),
            'activity' => $this->getActivity(),
            'is_priority' => $this->is_priority,
            'is_blocked_for_priority' => $this->is_blocked_for_priority,
            'all_child_count' => $this->qualification->follower_count,
            'new_child_count' => $this->qualification->new_follower_count,
            'active_child_count' => $this->qualification->active_follower_count,
        ];
    }
}
