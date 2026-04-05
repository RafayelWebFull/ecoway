<?php

namespace App\Enums;

enum OrderRecipientEnum: int
{

    case CLIENT = 0;

    case PARTNER = 1;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            OrderRecipientEnum::CLIENT => 'Client',
            OrderRecipientEnum::PARTNER => 'Partner',
        };
    }
}
