<?php

namespace App\Enums;

enum InvoiceTypeEnum: int
{
    case GROUP = 0;

    case PARTNER = 1;

    case CLIENT = 2;

    case BIRTHDAY = 3;

    case MOTHERS_DAY = 4;

    case RAMADAN = 5;

    case EID_AL_ADHA = 6;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public static function getLabel(self $value): string
    {
        return match ($value) {
            InvoiceTypeEnum::GROUP => 'group',
            InvoiceTypeEnum::PARTNER => 'partner',
            InvoiceTypeEnum::CLIENT => 'client',
            InvoiceTypeEnum::BIRTHDAY => 'birthday',
            InvoiceTypeEnum::MOTHERS_DAY => 'mothers_day',
            InvoiceTypeEnum::RAMADAN => 'ramadan',
            InvoiceTypeEnum::EID_AL_ADHA => 'eid_al_adha',
        };
    }
}
