<?php

namespace App\Enums;

enum UserCommentCharacteristicEnum: int
{
    case NEGATIVE = 0;
    case POSITIVE = 1;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public static function getLabel(self $value): string
    {
        return match ($value) {
            UserCommentCharacteristicEnum::NEGATIVE => 'Negative',
            UserCommentCharacteristicEnum::POSITIVE => 'Positive',
        };
    }
}
