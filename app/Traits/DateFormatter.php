<?php

namespace App\Traits;

use Carbon\Carbon;

trait DateFormatter
{
    /**
     * Format a date attribute.
     *
     * @param  string|null  $value
     * @param  string  $format
     * @return string|null
     */
    public function formatDate(?string $value, string $format = 'Y-m-d H:i:s'): ?string
    {
        return $value ? Carbon::parse($value)->format($format) : null;
    }
}
