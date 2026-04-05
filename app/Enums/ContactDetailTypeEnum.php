<?php

namespace App\Enums;

enum ContactDetailTypeEnum: int
{
    case PHONE = 0;
    case EMAIL = 1;

    case ADDITIONAL = 2;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public static function getLabel(self $value): string
    {
        return match ($value) {
            ContactDetailTypeEnum::PHONE => 'Phone',
            ContactDetailTypeEnum::EMAIL => 'Email',
            ContactDetailTypeEnum::ADDITIONAL => 'Additional',
        };
    }
}
