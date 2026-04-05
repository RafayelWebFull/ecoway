<?php

namespace App\Jobs;

use App\Services\ExportedFileService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Redis;

final class ExportDeliveryWithdrawRequestOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected int $deliveryWithdrawRequestId;

    protected object $user;

    public int $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct($deliveryWithdrawRequestId, $user)
    {
        $this->deliveryWithdrawRequestId = $deliveryWithdrawRequestId;
        $this->user = $user;
    }

    /**
     * Execute the job.
     */
    public function handle(ExportedFileService $exportedFileService): void
    {
        $deliveryWithdrawRequestId = $this->deliveryWithdrawRequestId;
        $user = $this->user;
        Redis::throttle('export')
            ->allow(100)
            ->every(59)
            ->block(59)
            ->then(function () use ($exportedFileService, $deliveryWithdrawRequestId, $user) {
                $exportedFileService->exportDeliveryWithdrawRequestOrders($deliveryWithdrawRequestId, $user);
            }, function () {
                $this->release(1);
            });
    }
}
