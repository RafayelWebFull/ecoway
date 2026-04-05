<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Site Business logic configs
    |--------------------------------------------------------------------------
    */

    'success_point' => env('SUCCESS_POINT', 50),
    'retirement_ready_months' => env('RETIREMENT_READY_MONTHS', 5),
    'retirement_nonactive_months' => env('RETIREMENT_NONACTIVE_MONTHS', 12),
    'zero_point' => env('ZERO_POINT', 0),
    'default_country_code' => env('DEFAULT_COUNTRY_CODE', 'EG'),
    'default_currency_code' => env('DEFAULT_CURRENCY_CODE', 'EGP'),
    'default_country_id' => env('DEFAULT_COUNTRY_Id', 1),
    'new_ecoway_start_date' => env('NEW_ECOWAY_START_DATE', '2025-04-01'),
];
