<?php

namespace App\Http\Resources\Admin\Period;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PeriodListResource extends JsonResource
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
            'name' => $this->name ?: null,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'total_tgv' => $this->histories[0]->tgv ?? 0,
        ];
    }
}
