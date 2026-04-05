<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class UserPeriodHistoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'period_name' => $this->period->name ?? 'N/A',
            'period_id' => $this->period_id,
            'created_at' => $this->period->start_date,
            'pv' => $this->point,
            'tgv' => $this->tgv,
        ];
    }
}
