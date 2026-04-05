<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class UserTeamResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'total_children_count' => $this['total_children_count'],
            'active_children_count' => $this['active_children_count'],
            'first_line_children_count' => $this['first_line_children_count'],
            'current_period_children_count' => $this['current_period_children_count'],
        ];
    }
}
