<?php

namespace App\Http\Resources\Bonus;

use App\Enums\BonusTypeEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetListOfBonusesResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'description' => $this->description,
            'amount' => $this->amount,
            'bonus' => BonusTypeEnum::from($this->bonus_type)->label(),
            'accrual_date' => $this->created_at,
        ];
    }
}
