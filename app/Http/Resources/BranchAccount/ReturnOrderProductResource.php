<?php

namespace App\Http\Resources\BranchAccount;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ReturnOrderProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'product_code' => $this->stockWithTrashed->productColor->code,
            'product_name' => $this->stockWithTrashed->productColor->translations->first()->color_name,
            'quantity' => $this->quantity,
        ];
    }
}
