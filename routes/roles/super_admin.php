<?php

use App\Http\Controllers\Api\Admin\BonusCalculationController;
use App\Http\Middleware\FinancialPasswordMiddleware;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['auth:api', 'verified']], function () {
    Route::middleware(['role:super-admin'])->group(function () {
        Route::group(['prefix' => 'admin'], function () {
            Route::post('bonus-calculation/start-calculation', [BonusCalculationController::class, 'startCalculation'])
                ->middleware(FinancialPasswordMiddleware::class);
            Route::get('bonus-calculation/check-status', [BonusCalculationController::class, 'checkStatus']);
            Route::post('bonus-calculation/finalize', [BonusCalculationController::class, 'finalize']);
        });
    });
});
