<?php

namespace App\Http\Resources\BranchAccount;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ReturnProductOrderResource extends JsonResource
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
            'branch_id' => $this->branch->ssid,
            'branch_name' => $this->branch->name,
            'products' => ReturnOrderProductResource::collection($this->whenLoaded('returnProductColors')),
            'status' => $this->status,
            'sent_date' => Carbon::parse($this->created_at)->format('d.m.Y H:i:s'),
        ];
    }
}
