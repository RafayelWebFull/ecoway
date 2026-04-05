<?php

namespace App\Enums;

enum PromotionResultTypeEnum: int
{
    case APPLIED = 1;

    case SKIPPED = 2;

    case FAILED = 3;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            PromotionResultTypeEnum::APPLIED => 'SKU Discount',
            PromotionResultTypeEnum::SKIPPED => 'Group Discount',
            PromotionResultTypeEnum::FAILED => 'Buy X Get Y',
        };
    }
}
