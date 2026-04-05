<?php

use App\Http\Controllers\Api\Admin\StockController;
use App\Http\Controllers\Api\Admin\StockOrderController;
use App\Http\Controllers\Api\BranchAccount\OrderController;
use App\Http\Controllers\Api\BranchAccount\ReturnProductOrderController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['auth:api', 'verified']], function () {
    Route::middleware(['role:branch-account'])->group(function () {
        Route::group(['prefix' => 'branch-account'], function () {
            Route::post('orders/create', [OrderController::class, 'createBranchOrder']);
            Route::get('users/get-user-for-branch-order', [UserController::class, 'getUserForBranchOrder']);
            Route::get('users/search-user-for-branch-order', [UserController::class, 'searchUserForBranchOrder']);
            Route::get('get-products-for-branch-order', [StockController::class, 'getProductsForBranchOrder']);
            Route::get('stock-orders', [StockOrderController::class, 'getBranchStockOrders']);
            Route::get('stock-orders/{id}', [StockOrderController::class, 'getBranchSingleStockOrder']);
            Route::post('change-stock-order-status', [StockOrderController::class, 'changeStockOrderStatusByBranch']);
            Route::post('export-stock-orders', [StockOrderController::class, 'exportBranchStockOrders']);
            Route::get('branch-stock-balances', [StockController::class, 'getBranchStockBalances']);
            Route::post('update-branch-stock-balance-count', [StockController::class, 'updateBranchStockBalanceCount']);
            Route::post('export-branch-stock-balances', [StockController::class, 'exportBranchStockBalances']);
            Route::get('get-all-products-for-branch-order', [StockController::class, 'getAllProductsForBranchOrder']);
            Route::apiResource('return-product-orders', ReturnProductOrderController::class)->only(['index', 'store']);
        });
    });
});
