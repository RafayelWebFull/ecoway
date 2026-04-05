<?php

use App\Enums\RoleEnum;
use App\Http\Controllers\Api\DeliveryAccount\DeliveryWithdrawRequestController;
use App\Http\Controllers\Api\DeliveryAccount\OrderController;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['auth:api', 'verified']], function () {
    Route::middleware(['role:delivery-account'])->group(function () {
        Route::group(['prefix' => 'delivery-account'], function () {
            Route::get('orders', [OrderController::class, 'getOrdersForDeliveryAccount']);
            Route::get('combined-orders', [OrderController::class, 'getCombinedOrdersForDeliveryAccount']);
            Route::post('change-order-status', [OrderController::class, 'changeSelectedOrdersStatus']);
            Route::post('export-orders', [OrderController::class, 'exportOrders']);
            Route::post('export-combined-orders', [OrderController::class, 'exportCombinedOrders']);
            Route::get('get-orders-info', [DeliveryWithdrawRequestController::class, 'getOrdersInfo']);
            Route::apiResource('delivery-withdraw-requests', DeliveryWithdrawRequestController::class)->except(['index']);
            Route::post('check-finance-password', [DeliveryWithdrawRequestController::class, 'checkFinancePassword']);
        });
    });
});
