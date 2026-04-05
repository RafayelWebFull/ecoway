<?php

namespace App\Jobs;

use App\Services\ExportedFileService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Redis\LimiterTimeoutException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Redis;

final class ExportListOfBonuses implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected int $periodId;

    protected object $user;

    public int $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct($periodId, $user)
    {
        $this->periodId = $periodId;
        $this->user = $user;
    }

    /**
     * Execute the job.
     *
     * @throws LimiterTimeoutException
     */
    public function handle(ExportedFileService $exportedFileService): void
    {
        $periodId = $this->periodId;
        $user = $this->user;
        Redis::throttle('export')
            ->allow(100)
            ->every(59)
            ->block(59)
            ->then(function () use ($exportedFileService, $periodId, $user) {
                $exportedFileService->exportListOfBonuses($periodId, $user);
            }, function () {
                $this->release(1);
            });
    }
}
