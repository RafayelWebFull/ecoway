<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\QualificationService;
use Illuminate\Console\Command;

final class UpdateUserQualificationsCommand extends Command
{
    protected $signature = 'user:update-qualifications {userId}';

    protected $description = 'Update Users Qualifications';

    public function __construct(
        private readonly QualificationService $qualificationService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $userId = (int) $this->argument('userId');
        $this->qualificationService->updateUpwardsTreeQualifications($userId);

        return 0;
    }
}
