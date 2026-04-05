<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Info for Export Excel Files
    |--------------------------------------------------------------------------
    */
    'user_export_storage_path' => env('USER_EXPORT_STORAGE_PATH', '/exports/users/'),
    'user_wallet_export_storage_path' => env('USER_WALLET_EXPORT_STORAGE_PATH', '/exports/users-wallets/'),
    'group_withdraw_storage_path' => env('GROUP_WITHDRAW_EXPORT_STORAGE_PATH', '/exports/group-withdraws/'),
    'order_export_storage_path' => env('ORDER_EXPORT_STORAGE_PATH', '/exports/orders/'),
    'group_transfer_storage_path' => env('GROUP_TRANSFER_EXPORT_STORAGE_PATH', '/exports/group-transfers/'),
    'combined_order_storage_path' => env('COMBINED_ORDER_STORAGE_PATH', '/exports/combined-orders/'),
    'general_stock_transaction_storage_path' => env(
        'GENERAL_STOCK_TRANSACTION_STORAGE_PATH',
        '/exports/general-stock-transactions/'
    ),
    'stock_order_storage_path' => env('STOCK_ORDER_STORAGE_PATH', '/exports/stock-orders/'),
    'period_storage_path' => env('PERIOD_STORAGE_PATH', '/exports/periods/'),
    'static_translation_storage_path' => env('STATIC_TRANSLATION_STORAGE_PATH', '/exports/static-translations/'),
    'bonus_list_storage_path' => env('BONUS_LIST_STORAGE_PATH', '/exports/bonus-list/'),
    'branch_stock_storage_path' => env('BRANCH_STOCK_STORAGE_PATH', '/exports/branch-stocks/'),
    'stock_analytics_storage_path' => env('STOCK_ANALYTICS_STORAGE_PATH', '/exports/stock-analytics/'),
    'stock_analytics_currency_storage_path' => env('STOCK_ANALYTICS_STORAGE_CURRENCY_PATH', '/exports/stock-analytics-currencies/'),
];
