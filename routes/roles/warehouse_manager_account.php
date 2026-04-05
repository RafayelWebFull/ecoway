<?php

use App\Enums\RoleEnum;
use App\Http\Controllers\Api\Admin\StockController;
use App\Http\Controllers\Api\Admin\StockOrderController;
use App\Http\Controllers\Api\WarehouseAccount\ReturnProductOrderController;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['auth:api', 'verified']], function () {
    Route::middleware(['role:warehouse-manager-account'])->group(function () {
        Route::group(['prefix' => 'warehouse-manager-account'], function () {});
    });
});
