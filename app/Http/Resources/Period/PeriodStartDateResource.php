<?php

namespace App\Http\Resources\Period;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PeriodStartDateResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'start_date' => $this->start_date,
        ];
    }
}
