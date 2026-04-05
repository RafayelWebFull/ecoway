<?php

namespace App\Traits;

use Carbon\Carbon;

trait DateRangeSanitizer
{
    protected function normalizeStartDate(?string $date): ?string
    {
        if (!$date) {
            return null;
        }

        $carbon = Carbon::parse($date);

        if ($carbon->format('H:i:s') === '00:00:00') {
            return $carbon->startOfDay()->toDateTimeString();
        }

        return $carbon->toDateTimeString();
    }

    protected function normalizeEndDate(?string $date): ?string
    {
        if (!$date) {
            return null;
        }

        $carbon = Carbon::parse($date);

        if ($carbon->format('H:i:s') === '00:00:00') {
            return $carbon->endOfDay()->toDateTimeString();
        }

        return $carbon->toDateTimeString();
    }
}

