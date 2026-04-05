<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Repository\UserRepositoryInterface;
use App\Services\QualificationService;
use Illuminate\Console\Command;

final class UpdateUserChildrenCountAfterBonusCalculationCommand extends Command
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly QualificationService $qualificationService
    ) {
        parent::__construct();
    }

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:update-user-children-count-after-bonus-calculation-command';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update All Users Children Count After Bonus Calculation';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $users = $this->userRepository->all();

        $progressBar = $this->output->createProgressBar($users->count());
        $progressBar->start();

        foreach ($users as $user) {
            $this->qualificationService->updateUserChildrenCountAfterBonusCalculation($user->id);
            $progressBar->advance();
        }

        $progressBar->finish();
        echo PHP_EOL;

        return 0;
    }
}
