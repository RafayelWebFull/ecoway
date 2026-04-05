<?php

namespace App\Traits;

trait RoundsFloats
{
    /**
     * Rounds a float value to the specified decimal precision.
     *
     * @param  float  $value  The float value to be rounded
     * @param  int  $precision  The number of decimal places to round to (default is 2)
     * @return float The rounded float value
     */
    public function roundValues(float $value, int $precision = 2): float
    {
        return round($value, $precision);
    }
}
