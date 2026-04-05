<?php

namespace App\Enums;

enum PromotionTypeEnum: int
{
    case SKU_DISCOUNT = 1;

    case GROUP_DISCOUNT = 2;

    case BUY_X_GET_Y = 3;

    case COMBO_DISCOUNT = 4;

    case PV_THRESHOLD_GIFT = 5;

    case PV_THRESHOLD_INVOICE_DISCOUNT = 6;

    case FREE_SHIPPING = 7;

    public function label(): string
    {
        return self::getLabel($this);
    }

//    get function name from type
    public function handler(): string
    {
        return match($this) {
            self::SKU_DISCOUNT => 'handleSkuDiscount',
            self::GROUP_DISCOUNT => 'handleGroupDiscount',
            self::BUY_X_GET_Y => 'handleBuyXGetY',
            self::COMBO_DISCOUNT => 'handleComboDiscount',
            self::PV_THRESHOLD_GIFT => 'handlePvThresholdGift',
            self::PV_THRESHOLD_INVOICE_DISCOUNT => 'handlePvThresholdInvoiceDiscount',
            self::FREE_SHIPPING => 'handleFreeShipping',
        };
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            PromotionTypeEnum::SKU_DISCOUNT => 'SKU Discount',
            PromotionTypeEnum::GROUP_DISCOUNT => 'Group Discount',
            PromotionTypeEnum::BUY_X_GET_Y => 'Buy X Get Y',
            PromotionTypeEnum::COMBO_DISCOUNT => 'Combo Discount',
            PromotionTypeEnum::PV_THRESHOLD_GIFT => 'PV Threshold Gift',
            PromotionTypeEnum::PV_THRESHOLD_INVOICE_DISCOUNT => 'PV Threshold Invoice Discount',
            PromotionTypeEnum::FREE_SHIPPING => 'Free Shipping',
        };
    }
}
