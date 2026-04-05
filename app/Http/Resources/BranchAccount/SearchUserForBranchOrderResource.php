<?php

namespace App\Http\Resources\BranchAccount;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class SearchUserForBranchOrderResource extends JsonResource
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
            'ssid' => $this->ssid,
            'name' => $this->name,
        ];
    }
}
