<?php

namespace App\Enums;

enum InformationManagementPageType: string
{
    case LINK = 'link';

    case TEXT = 'text';

    public function label(): string
    {
        return self::getLabel($this);
    }

    public static function getLabel(self $value): string
    {
        return match ($value) {
            InformationManagementPageType::LINK => 'Link',
            InformationManagementPageType::TEXT => 'Text'
        };
    }
}
