<?php

namespace App\Http\Resources\MarketingInformationPageResource;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class MarketingInfSubPageResource extends JsonResource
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
            'file' => url($this->file?->name),
            'link' => $this->link,
        ];
    }
}
