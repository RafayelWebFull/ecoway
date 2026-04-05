<?php

namespace App\Jobs;

use App\Services\QualificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Redis\LimiterTimeoutException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Redis;

final class UpdateUsersChildrenCountAfterChangeUserMentorJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        private readonly int $newParentId,
        private readonly int $oldParentId,
    ) {}

    /**
     * Execute the job.
     *
     * @throws LimiterTimeoutException
     */
    public function handle(QualificationService $qualificationService): void
    {
        $newParentId = $this->newParentId;
        $oldParentId = $this->oldParentId;
        Redis::throttle('followers')
            ->allow(100)
            ->every(5)
            ->block(1)
            ->then(function () use ($qualificationService, $newParentId, $oldParentId) {

                $qualificationService->updateUsersChildrenCountAfterChangeUserMentor($newParentId, $oldParentId);

            }, function () {
                $this->release(1);
            });
    }
}
