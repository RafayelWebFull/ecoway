<?php

namespace App\Enums;

enum UpdateProfileStatusEnum: string
{
    case PENDING = 'pending';

    case APPROVED = 'approved';

    case REJECTED = 'rejected';

    public function label(): string
    {
        return self::getLabel($this);
    }

    public static function getLabel(self $value): string
    {
        return match ($value) {
            UpdateProfileStatusEnum::PENDING => 'Pending',
            UpdateProfileStatusEnum::APPROVED => 'Approved',
            UpdateProfileStatusEnum::REJECTED => 'Rejected',
        };
    }
}
