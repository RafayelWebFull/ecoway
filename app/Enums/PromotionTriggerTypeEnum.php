<?php

namespace App\Enums;

enum PromotionTriggerTypeEnum: int
{
    case PRODUCT_IN_CART = 1;

    case GROUP_IN_CART = 2;

    case PRODUCT_QTY = 3;

    case PV_THRESHOLD = 4;

    case ALWAYS = 5;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            PromotionTriggerTypeEnum::PRODUCT_IN_CART => 'Product In Cart',
            PromotionTriggerTypeEnum::GROUP_IN_CART => 'Group In Cart',
            PromotionTriggerTypeEnum::PRODUCT_QTY => 'Product Qty',
            PromotionTriggerTypeEnum::PV_THRESHOLD => 'PV Threshold',
            PromotionTriggerTypeEnum::ALWAYS => 'Always',

        };
    }
}
