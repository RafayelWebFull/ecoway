<?php

declare(strict_types=1);

namespace App\Enums;

enum DocumentTypeEnum: string
{
    case PASSPORT = 'passport';
    case NATIONAL_ID = 'national_id';

    public function label(): string
    {
        return self::getLabel($this);
    }

    public static function getLabel(self $value): string
    {
        return match ($value) {
            DocumentTypeEnum::PASSPORT => 'Passport',
            DocumentTypeEnum::NATIONAL_ID => 'National ID'
        };
    }
}
