<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Repository\UserRepositoryInterface;
use Illuminate\Console\Command;

final class OldDbRetiredUsersProcess extends Command
{
    protected $signature = 'old-users:retired-process';

    protected $description = 'Remove or move to retired database';

    public function __construct(
        private readonly UserRepositoryInterface $userRepository
    )
    {
        parent::__construct();
    }

    public function handle(): void
    {
        $retiredUsers = $this->userRepository->findWhere([
            'retired' => 2
        ]);

        $progressBar = $this->output->createProgressBar();
        $progressBar->setMaxSteps(count($retiredUsers));
        $progressBar->start();

        foreach ($retiredUsers as $retiredUser) {
            if($retiredUser->id === 1) {
                continue;
            }
            $this->userRepository->forcedDelete($retiredUser->id);

            $progressBar->advance();
        }

        $progressBar->finish();
        echo PHP_EOL;
    }
}
