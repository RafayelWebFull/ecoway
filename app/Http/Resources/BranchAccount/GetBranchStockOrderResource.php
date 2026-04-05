<?php

namespace App\Http\Resources\BranchAccount;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetBranchStockOrderResource extends JsonResource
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
            'date' => Carbon::parse($this->created_at)->format('d.m.Y H:i:s'),
            'status' => $this->status,
            'total_points' => round($this->stockOrderProductColors->sum(fn ($color) => ($color->stock->productColor->product->point ?? 0) * $color->count)),
            'total_amount' => $this->total_amount,
            'is_return' => $this->is_return,
        ];
    }
}
