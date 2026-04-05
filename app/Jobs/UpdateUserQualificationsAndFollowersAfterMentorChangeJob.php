<?php

namespace App\Jobs;

use App\Services\QualificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class UpdateUserQualificationsAndFollowersAfterMentorChangeJob implements ShouldQueue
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
     */
    public function handle(QualificationService $qualificationService): void
    {
        $qualificationService->updateUpwardsTreeQualifications($this->newParentId);
        $qualificationService->updateUpwardsTreeQualifications($this->oldParentId);
        $qualificationService->updateUsersChildrenCountAfterChangeUserMentor($this->newParentId, $this->oldParentId);
    }
}
