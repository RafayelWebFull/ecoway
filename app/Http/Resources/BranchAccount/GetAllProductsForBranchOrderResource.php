<?php

namespace App\Http\Resources\BranchAccount;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetAllProductsForBranchOrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'product_colors' => GetProductColorForBranchOrderResource::collection($this->colors),
        ];
    }
}
