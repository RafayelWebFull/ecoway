<?php

namespace App\Console\Commands;

use App\Enums\NotificationTypeEnum;
use App\Services\NotificationService;
use App\Services\Retired\RetiredUserService;
use Illuminate\Console\Command;

final class UsersSetRetired extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:set-retired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Set Ready to Retired inactive users';

    public function __construct(
        private readonly RetiredUserService $retiredUserService,
        private readonly NotificationService $notificationService,
    ) {
        parent::__construct();
    }

    public function handle(): void
    {
        $this->info('Starting the retirement process...');

        // Process never active users
        $this->info('Processing never active users...');
        $this->processUsers(
            $this->retiredUserService->getRetireNeverActive(),
            'Retiring never active users'
        );

        // Process recently nonactive users
        $this->info('Processing recently nonactive users...');
        $this->processUsers(
            $this->retiredUserService->getRetireRecentlyNonactive(),
            'Retiring recently nonactive users'
        );

        $this->info('Retirement process completed successfully.');
    }

    private function processUsers(object $users, string $task): void
    {
        $progressBar = $this->output->createProgressBar($users->count());
        $progressBar->start();

        foreach ($users as $user) {
            $this->retiredUserService->setRetired(collect([$user]));
            $this->sendRetiredNotification(NotificationTypeEnum::PARTNER_STATUS_RETIRED->value, $user);
            if ($user->parent) {
                $this->sendRetiredNotification(
                    NotificationTypeEnum::RETIRED_STATUS_FOR_PARTNER->value,
                    $user->parent
                );
            }
            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine();
        $this->info("{$task} completed.");
    }

    private function sendRetiredNotification(int $notificationType, object $user): void
    {
        $this->notificationService->createNotification($user, $notificationType);
    }
}
