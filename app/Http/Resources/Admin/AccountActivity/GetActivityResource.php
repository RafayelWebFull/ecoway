<?php

namespace App\Http\Resources\Admin\AccountActivity;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetActivityResource extends JsonResource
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
            'modifier_id' => $this->user_id,
            'carrier_id' => $this->carrier_id,
            'type' => $this->type,
            'text' => $this->text,
            'modifier' => $this->user?->name,
            'date' => Carbon::parse($this->created_at)->format('Y-m-d'),
            'time' => Carbon::parse($this->created_at)->format('H:i:s'),
        ];
    }
}
