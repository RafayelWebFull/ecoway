<?php

use App\Http\Middleware\CheckUserBlockMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'as' => 'passport.',
    'prefix' => config('passport.path', 'oauth'),
    'namespace' => '\Laravel\Passport\Http\Controllers',
    'middleware' => ['check_user_block'],
], function () {
    Route::post('/token', ['as' => 'token', 'uses' => 'AccessTokenController@issueToken']);
});
