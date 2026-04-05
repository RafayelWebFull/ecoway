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

class ExportTranslationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $filters;

    protected object $user;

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
                $exportedFileService->exportStaticTranslations($filters, $user);
            }, function () {
                $this->release(1);
            });
    }
}
