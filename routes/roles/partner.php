<?php

use App\Http\Controllers\Api\UpdatePriorityContactController;
use App\Http\Controllers\Api\UpdateProfileRequestController;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['auth:api', 'verified']], function () {
    Route::middleware(['no-roles'])->group(function () {
        Route::get('update-profile-requests/users/get-for-user', [UpdateProfileRequestController::class, 'getForUser']);
        Route::apiResource('update-profile-requests', UpdateProfileRequestController::class)
            ->only('store', 'update');
        Route::get('priority-contact-requests/get-for-user', [UpdatePriorityContactController::class, 'getForUser']);
        Route::put('priority-contact-requests/update', [UpdatePriorityContactController::class, 'update']);
        Route::apiResource('priority-contact-requests', UpdatePriorityContactController::class)
            ->only('store');

    });
});
