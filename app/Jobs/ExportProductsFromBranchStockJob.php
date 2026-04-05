<?php

namespace App\Jobs;

use App\Formatters\Interfaces\GetProductFromBranchStockRequestFormatterInterface;
use App\Services\ExportedFileService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Redis\LimiterTimeoutException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Redis;

final class ExportProductsFromBranchStockJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected GetProductFromBranchStockRequestFormatterInterface $filters;

    protected object $user;

    public int $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct($filters, $user)
    {
        $this->filters = $filters;
        $this->user = $user;
    }

    /**
     * Execute the job.
     *
     * @throws LimiterTimeoutException
     */
    public function handle(ExportedFileService $exportedFileService): void
    {
        $filters = $this->filters;
        $user = $this->user;
        Redis::throttle('export')
            ->allow(100)
            ->every(59)
            ->block(59)
            ->then(function () use ($exportedFileService, $filters, $user) {
                $exportedFileService->exportProductsFromBranchStock($filters, $user);
            }, function () {
                $this->release(1);
            });
    }
}
