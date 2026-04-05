<?php

namespace App\Http\Resources\BranchAccount;

use App\Http\Resources\Product\FileResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetProductColorForBranchOrderResource extends JsonResource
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
            'code' => $this->code,
            'color_code' => $this->color_code,
            'price_cu' => $this->product->price_cu,
            'price_gft' => $this->product->price_gft,
            'point' => $this->product->point,
            'files' => FileResource::collection($this->files),
            'name' => $this->translations->first()?->color_name,
            'count' => $this->stocks->first()?->count,
        ];
    }
}
