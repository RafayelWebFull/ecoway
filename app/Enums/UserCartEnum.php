<?php

declare(strict_types=1);

namespace App\Enums;

enum UserCartEnum: string
{
    case PENDING = 'pending';

    case PURCHASED = 'purchased';

    case CANCELED = 'canceled';

    public function label(self $value): string
    {
        return match ($value) {
            UserCartEnum::PENDING => self::PENDING->value,
            UserCartEnum::PURCHASED => self::PURCHASED->value,
            UserCartEnum::CANCELED => self::CANCELED->value,
        };
    }

}
