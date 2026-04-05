<?php

namespace App\Enums;

enum PromotionActionTypeEnum: int
{
    case DISCOUNT_PERCENT = 1;

    case BUNDLE_PRICE = 2;

    case BUY_X_GET_Y = 3;

    case COMBO_DISCOUNT_TARGET = 4;

    case GIFT_PRODUCT = 5;

    case INVOICE_DISCOUNT_PERCENT = 6;

    case FREE_SHIPPING = 7;


    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            PromotionActionTypeEnum::DISCOUNT_PERCENT => 'Discount Percent',
            PromotionActionTypeEnum::BUY_X_GET_Y => 'Buy X Get Y',
            PromotionActionTypeEnum::COMBO_DISCOUNT_TARGET => 'Combo Discount Target',
            PromotionActionTypeEnum::BUNDLE_PRICE => 'Bundle Price',
            PromotionActionTypeEnum::GIFT_PRODUCT => 'Gift Product',
            PromotionActionTypeEnum::INVOICE_DISCOUNT_PERCENT => 'Invoice Discount Percent',
            PromotionActionTypeEnum::FREE_SHIPPING => 'Free Shipping',
        };
    }
}
