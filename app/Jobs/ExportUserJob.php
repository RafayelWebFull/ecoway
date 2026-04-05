<?php

namespace App\Jobs;

use App\Formatters\Interfaces\GetUserWithChildrenRequestFormatterInterface;
use App\Services\ExportedFileService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Redis\LimiterTimeoutException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Redis;

final class ExportUserJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected GetUserWithChildrenRequestFormatterInterface $formatedFilters;

    protected object $user;

    protected array $filters;

    /**
     * Create a new job instance.
     */
    public function __construct($formatedFilters, $user, $filters)
    {
        $this->formatedFilters = $formatedFilters;
        $this->user = $user;
        $this->filters = $filters;
    }

    /**
     * Execute the job.
     * @throws LimiterTimeoutException
     */
    public function handle(ExportedFileService $exportedFileService): void
    {
        $formatedFilters = $this->formatedFilters;
        $user = $this->user;
        $filters = $this->filters;
        Redis::throttle('export')
            ->allow(100)
            ->every(59)
            ->block(59)
            ->then(function () use ($exportedFileService, $formatedFilters, $user, $filters) {
                $exportedFileService->exportUsers($formatedFilters, $user, $filters);
            }, function () {
                $this->release(1);
            });
    }
}
