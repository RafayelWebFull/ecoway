<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Repository\UserRepositoryInterface;
use App\Services\QualificationService;
use Illuminate\Console\Command;

final class UpdateAllUsersQualificationsCommand extends Command
{
    protected $signature = 'users:update-qualifications';

    protected $description = 'Update All Users Qualifications';

    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly QualificationService $qualificationService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $users = $this->userRepository->getReversedActiveUsers();

        $progressBar = $this->output->createProgressBar($users->count());
        $progressBar->start();
        foreach ($users as $user) {
            $this->qualificationService->updateUserQualification($user->id);
            $progressBar->advance();
        }
        $progressBar->finish();
        echo PHP_EOL;
        return 0;
    }
}
