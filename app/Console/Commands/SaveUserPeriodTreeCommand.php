<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Repository\UserRepositoryInterface;
use App\Services\UserPeriodHistoryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

final class SaveUserPeriodTreeCommand extends Command
{
    protected $signature = 'users:save-current-period-tree';

    protected $description = 'Save User current period before period close';

    public function __construct(
        private readonly UserPeriodHistoryService $userPeriodHistoryService,
        private readonly UserRepositoryInterface $userRepository
    )
    {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $users = $this->userRepository->getAllUsersWithQualificaiton();

            $progressBar = $this->output->createProgressBar();
            $progressBar->setMaxSteps($users->count());
            $progressBar->start();

            foreach ($users as $user) {
                $this->userPeriodHistoryService->saveCurrentPeriod($user);
                $progressBar->advance();
            }

            $progressBar->finish();
            echo PHP_EOL;
        } catch (\Exception $e) {
            Log::error($e->getMessage());
        }

        return 0;
    }
}
