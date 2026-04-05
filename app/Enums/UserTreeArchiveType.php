<?php

namespace App\Enums;

enum UserTreeArchiveType: int
{
    case FOR_DATA = 0;

    case FOR_EXPORT = 1;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            UserTreeArchiveType::FOR_DATA => 'For Data',
            UserTreeArchiveType::FOR_EXPORT => 'For Export',
        };
    }
}
