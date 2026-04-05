<?php

namespace App\Jobs;

use App\Formatters\Interfaces\CreateNewNotificationRequestFormatterInterface;
use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Redis\LimiterTimeoutException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Redis;

final class CreateNewNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected CreateNewNotificationRequestFormatterInterface $notificationData;

    protected object $user;

    public int $tries = 3;

    public function __construct(CreateNewNotificationRequestFormatterInterface $notificationData, object $user)
    {
        $this->notificationData = $notificationData;
        $this->user = $user;
    }

    /**
     * Execute the job.
     *
     * @throws LimiterTimeoutException
     */
    public function handle(NotificationService $notificationService): void
    {
        $notificationData = $this->notificationData;
        $user = $this->user;
        Redis::throttle('notifications')
            ->allow(100)
            ->every(59)
            ->block(59)
            ->then(function () use ($notificationData, $notificationService, $user) {
                $notificationService->createNewNotificationForPartner($notificationData, $user);
            }, function () {
                $this->release(1);
            });
    }
}
