<?php

namespace App\Enums;

enum PriorityUserContactStatusEnum: string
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
            PriorityUserContactStatusEnum::PENDING => 'Pending',
            PriorityUserContactStatusEnum::APPROVED => 'Approved',
            PriorityUserContactStatusEnum::REJECTED => 'Rejected',
        };
    }
}
