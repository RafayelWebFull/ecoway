<?php

namespace App\Jobs;

use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Redis\LimiterTimeoutException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

final class BirthdayNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Execute the job.
     * @throws LimiterTimeoutException
     */
    public function handle(NotificationService $notificationService): void
    {
        Redis::throttle('notifications')
            ->allow(100)
            ->every(59)
            ->block(59)
            ->then(function () use ($notificationService) {
                Log::info('Creating birthday notifications.');
                $notificationService->createBirthdayNotification();
            }, function () {
                Log::warning('Notification job throttled. Retrying in 1 minute.');
                $this->release(1);
            });
    }

}
