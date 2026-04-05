<?php

namespace App\Http\Resources\User;

use App\Enums\Rank\RanksEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class UserWithChildrenFormArchiveResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->pos ? (int) collect(explode('.', $this->pos))->last() : null,
            'name' => $this->name,
            'ssid' => $this->ssid,
            'parent_ssid' => $this->parent_ssid,
            'is_priority' => $this->is_priority,
            'is_blocked_for_priority' => $this->is_blocked_for_priority,
            'pv' => $this->pv,
            'pgv' => $this->pgv,
            'tgv' => $this->tgv,
            'rank_id' => $this->rank_id,
            'rank' => RanksEnum::from($this->rank_id)->label(),
            'activity' => $this->getActivity(),
            'all_child_count' => $this->follower_count,
            'new_child_count' => $this->new_follower_count,
            'active_child_count' => $this->active_follower_count,
        ];
    }
}
