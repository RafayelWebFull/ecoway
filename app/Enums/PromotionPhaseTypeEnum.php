<?php

namespace App\Enums;

enum PromotionPhaseTypeEnum: int
{
    case PRE_DISCOUNT = 1;

    case POST_DISCOUNT = 2;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            PromotionPhaseTypeEnum::PRE_DISCOUNT => 'Pre Discount',
            PromotionPhaseTypeEnum::POST_DISCOUNT => 'Post Discount',
        };
    }
}
