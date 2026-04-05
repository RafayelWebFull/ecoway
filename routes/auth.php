<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\RegistrationController;
use App\Http\Middleware\RegistrationReferralMiddleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::post('registration', [RegistrationController::class, 'registration'])->middleware(RegistrationReferralMiddleware::class);
Route::post('/forgot-password', [ForgotPasswordController::class, 'forgotPassword'])->name('password.email');
Route::post('/reset-password', [ForgotPasswordController::class, 'resetPassword'])->name('password.reset');
Route::post('/check-reset-password-code', [ForgotPasswordController::class, 'checkResetPasswordCode']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:api');
Route::post('/verify-email', [RegistrationController::class, 'verifyEmail'])->name('verification');
