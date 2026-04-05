<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\QualificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Redis\LimiterTimeoutException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Redis;

final class UpdateUserQualificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $userId;

    public function __construct(
        int $userId,
    ){
        $this->userId = $userId;
    }

    /**
     * @throws LimiterTimeoutException
     */
    public function handle(
        QualificationService $qualificationsService
    ): void
    {
        $userId = $this->userId;
        Redis::throttle('qualifications')->allow(600)
            ->every(59)
            ->block(59)
            ->then(
                function ()
                use($qualificationsService, $userId) {
                    $qualificationsService->checkAndUpdateUserQualifications(
                        $userId
                    );
            }, function () {
                // Could not obtain lock...
                $this->release(1);
            });
    }
}
