<?php

namespace App\Http\Resources\Admin\MentorHistory;

use App\Enums\UserActivityEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

final class UserMentorPeriodsHistoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'period_id' => $this->period_id,
            'period_name' => $this->period->name ?: Carbon::parse($this->period->start_date)->translatedFormat('F Y'),
            'activity' => ($this->point >= config('ecoway-conf.success_point'))
                ? UserActivityEnum::ACTIVE->value
                : UserActivityEnum::INACTIVE->value,
            'rank_id' => $this->rank_id,
            'pv' => $this->point,
            'pgv' => $this->pgv,
            'tgv' => $this->tgv,
            'is_first_time_in_this_rank' => $this->is_first_time_in_this_rank,
            'active_children_count' => $this->active_children_count,
            'new_active_children_count' => $this->new_active_children_count,
        ];
    }
}
