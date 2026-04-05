<?php

namespace App\Http\Resources\BranchAccount;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BranchProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'total_count' => $this->total_count,
            'branch_name' => $this->user->name,
            'branch_id' => $this->user->id
        ];
    }
}
