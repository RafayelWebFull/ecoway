<?php

namespace App\Http\Resources\Admin\LandingBanner;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class LandingBannerResource extends JsonResource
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
            'is_active' => $this->is_active,
            'image' => url($this->file?->name),
        ];
    }
}
