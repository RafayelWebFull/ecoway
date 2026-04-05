<?php

use App\Enums\Rank\RanksEnum;

return [

    /*
    |--------------------------------------------------------------------------
    | Site Business logic configs
    |--------------------------------------------------------------------------
    */

    'personal_bonus_percent' => env('PERSONAL_BONUS_PERCENT', 40),

    'period_budget' => env('BONUS_PERIOD_BUDGET', 1000000),
    'higher_d' => env('HIGHER_D', RanksEnum::DIRECTOR_ID->value),
    'fast_start_bonus' => env('FAST_START_BONUS', 200),
    'fast_start_min_periods' => env('FAST_START_PERIODS', 3),
    'fast_start_max_periods' => env('FAST_START_PERIODS', 6),
];
