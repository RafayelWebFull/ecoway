<?php

namespace App\Enums;

enum TransactionCurrencyTypeEnum: int
{
    case CU = 0;

    case GFT = 1;

    case EXTERNAL = 2;

    case CU_EXTERNAL = 3;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            TransactionCurrencyTypeEnum::CU => 'CU',
            TransactionCurrencyTypeEnum::GFT => 'GFT',
            TransactionCurrencyTypeEnum::EXTERNAL => 'EXTERNAL',
            TransactionCurrencyTypeEnum::CU_EXTERNAL => 'CU_EXTERNAL',
        };
    }

    public static function fromLabel(string $label): ?self
    {
        return match ($label) {
            'CU' => self::CU,
            'GFT' => self::GFT,
            'EXTERNAL' => self::EXTERNAL,
            'CU_EXTERNAL' => self::CU_EXTERNAL,
            default => null,
        };
    }

    public static function valueFromLabel(string $label): ?int
    {
        $enum = self::fromLabel($label);

        return $enum?->value;
    }
}
