<?php

namespace App\Http\Resources\Promotion;

use App\Http\Resources\Product\FileResource;
use App\Traits\GetGroupedRegions;
use Illuminate\Http\Resources\Json\JsonResource;

final class PromotionResource extends JsonResource
{
    use GetGroupedRegions;

    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'priority' => $this->priority,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'is_active' => $this->is_active,
            'products' => GetProductsForPromotion::collection($this->products),
            'access_to_promotion' => $this->access_to_promotion,
            'regions' => $this->getGroupedRegions($this->regions),
            'branch_restriction' => $this->branches,
            'personal_pv_terms' => [
                'period' => $this->period_id,
                'from_pv' => $this->from_pv,
                'to_pv' => $this->to_pv,
            ],
            'files' => $this->files ? new FileResource($this->files) : null,
            'translations' => PromotionTranslationResource::collection($this->translations),
        ];
    }
}
