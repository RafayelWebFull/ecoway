<?php

namespace App\Console;

use App\Console\Commands\RecalculateUsersPositionsCommand;
use App\Console\Commands\RefreshProductAvailabilityForUsersCommand;
use App\Console\Commands\UpdateAllUsersQualificationsCommand;
use App\Console\Commands\UpdateUserChildrenCountCommand;
use App\Jobs\BirthdayNotificationJob;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Schedule::command(RefreshProductAvailabilityForUsersCommand::class)
    ->dailyAt('00:00')
    ->onSuccess(function () {
        Log::info('RefreshProductAvailabilityForUsersCommand executed successfully at '.now());
    })
    ->onFailure(function () {
        Log::error('RefreshProductAvailabilityForUsersCommand execution failed at '.now());
    })
    ->withoutOverlapping();

Schedule::job(new BirthdayNotificationJob)->dailyAt('00:10')
    ->before(function () {
        Log::info('BirthdayNotificationJob is about to execute at '.now());
    })
    ->onSuccess(function () {
        Log::info('BirthdayNotificationJob executed successfully at '.now());
    })
    ->onFailure(function () {
        Log::error('BirthdayNotificationJob execution failed at '.now());
    })
    ->withoutOverlapping();

Schedule::command(UpdateUserChildrenCountCommand::class)->dailyAt('00:30')
    ->onSuccess(function () {
        Log::info('UpdateUserChildrenCountCommand executed successfully at '.now());
    })
    ->onFailure(function () {
        Log::error('UpdateUserChildrenCountCommand execution failed at '.now());
    })
    ->withoutOverlapping();

Schedule::command(UpdateAllUsersQualificationsCommand::class)->dailyAt('01:00')
    ->onSuccess(function () {
        Log::info('UpdateAllUsersQualificationsCommand executed successfully at '.now());
    })
    ->onFailure(function () {
        Log::error('UpdateAllUsersQualificationsCommand execution failed at '.now());
    })
    ->withoutOverlapping();

Schedule::command(RecalculateUsersPositionsCommand::class)->dailyAt('01:30')
    ->onSuccess(function () {
        Log::info('RecalculateUsersPositionsCommand executed successfully at '.now());
    })
    ->onFailure(function () {
        Log::error('RecalculateUsersPositionsCommand execution failed at '.now());
    })
    ->withoutOverlapping();

