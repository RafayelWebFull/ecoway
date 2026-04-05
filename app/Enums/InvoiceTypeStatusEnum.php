<?php

namespace App\Enums;

enum InvoiceTypeStatusEnum: int
{
    case MOTHERS_DAY = 1;

    case RAMADAN = 2;

    case EID_AL_ADHA = 3;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public static function getLabel(self $value): string
    {
        return match ($value) {
            InvoiceTypeStatusEnum::MOTHERS_DAY => 'mothers_day',
            InvoiceTypeStatusEnum::RAMADAN => 'ramadan',
            InvoiceTypeStatusEnum::EID_AL_ADHA => 'eid_al_adha',
        };
    }
}
