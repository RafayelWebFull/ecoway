<?php

namespace App\Jobs;

use App\Formatters\Interfaces\GetCombinedOrdersForDeliveryAccountRequestFormatterInterface;
use App\Services\ExportedFileService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Redis;

final class ExportDeliveryAccountDeliveryOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected GetCombinedOrdersForDeliveryAccountRequestFormatterInterface $filters;

    protected object $user;

    protected array $multipleOrderNumbers;

    public int $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct($filters, $user, $multipleOrderNumbers)
    {
        $this->filters = $filters;
        $this->user = $user;
        $this->multipleOrderNumbers = $multipleOrderNumbers;
    }

    /**
     * Execute the job.
     */
    public function handle(ExportedFileService $exportedFileService): void
    {
        $filters = $this->filters;
        $user = $this->user;
        $multipleOrderNumbers = $this->multipleOrderNumbers;
        Redis::throttle('export')
            ->allow(100)
            ->every(59)
            ->block(59)
            ->then(function () use ($exportedFileService, $filters, $user, $multipleOrderNumbers) {
                $exportedFileService->exportDeliverAccountCombinedOrders($filters, $user, $multipleOrderNumbers);
            }, function () {
                $this->release(1);
            });
    }
}
