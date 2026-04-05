<?php

namespace App\Jobs;

use App\Formatters\Interfaces\GetUserWalletByTypeRequestFormatterInterface;
use App\Services\ExportedFileService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Redis;

final class ExportGroupWithdrawalPartnerJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected GetUserWalletByTypeRequestFormatterInterface $filters;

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
                $exportedFileService->exportWithdrawGroupPartners($filters, $user);
            }, function () {
                $this->release(1);
            });
    }
}
