<?php

namespace App\Console\Commands;

use App\Repository\UserRepositoryInterface;
use App\Services\QualificationService;
use Illuminate\Console\Command;

final class UpdateUserChildrenCountCommand extends Command
{
    protected $signature = 'users:update-children-count';

    protected $description = 'Update All Users Children Count';

    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly QualificationService $qualificationService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $users = $this->userRepository->all();

        $progressBar = $this->output->createProgressBar($users->count());
        $progressBar->start();
        foreach ($users as $user) {
            $this->qualificationService->updateUserChildrenCount($user->id);
            $progressBar->advance();
        }
        $progressBar->finish();
        echo PHP_EOL;

        return 0;
    }
}
