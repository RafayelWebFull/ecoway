<?php

declare(strict_types=1);

namespace App\Enums;

enum StatusEnum: string {
    case PENDING = 'Pending';
    case APPROVED = 'Approved';
    case DECLINED = 'Declined';

    public function label(): string {
        return static::getLabel($this);
    }

    public static function getLabel(self $value): string {
        return match ($value) {
            StatusEnum::PENDING => 'pending',
            StatusEnum::APPROVED => 'approved',
            StatusEnum::DECLINED => 'declined'
        };
    }
}
