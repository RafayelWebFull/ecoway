<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Repository\UserRepositoryInterface;
use App\Services\QualificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Console\Command\Command as CommandAlias;

/**
 * Command to recalculate user rank
 */
final class RecalculateUserRankCommand extends Command
{
    protected $signature = 'user:recalculate-rank
                            {userId? : The ID of the user to recalculate rank for}
                            {--all : Recalculate rank for all users (only rank, uses existing PGV/TGV)}
                            {--full : Also update PGV and TGV before recalculating rank}';

    protected $description = 'Recalculate user rank. Use --all to process all users (rank only). Add --full to also update PGV/TGV.';

    public function __construct(
        private readonly QualificationService $qualificationService,
        private readonly UserRepositoryInterface $userRepository
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $processAll = $this->option('all');
        $fullUpdate = $this->option('full');

        if ($processAll) {
            return $this->processAllUsers($fullUpdate);
        }

        $userId = (int) $this->argument('userId');
        if (!$userId) {
            $this->error('Please provide a user ID or use --all flag.');
            return CommandAlias::FAILURE;
        }

        return $this->processSingleUser($userId, $fullUpdate);
    }

    private function processSingleUser(int $userId, bool $fullUpdate): int
    {
        try {
            DB::beginTransaction();

            if ($fullUpdate) {
                $this->info("Updating PGV, TGV, and rank for user ID: {$userId}");
                $this->qualificationService->checkAndUpdateUserQualifications($userId);
                $this->info("✓ User ID {$userId}: qualifications and rank updated successfully!");
            } else {
                $this->info("Recalculating rank for user ID: {$userId}");
                $this->qualificationService->recalculateUserRank($userId);
                $this->info("✓ User ID {$userId}: rank recalculated successfully!");
            }

            DB::commit();
            return CommandAlias::SUCCESS;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("Error processing user ID {$userId}: " . $e->getMessage());
            return CommandAlias::FAILURE;
        }
    }

    private function processAllUsers(bool $fullUpdate): int
    {
        $this->info('Fetching all users...');
        $users = $this->userRepository->getAllUsersWithQualificaiton();
        $totalUsers = $users->count();

        $operation = $fullUpdate
            ? 'PGV, TGV, and rank recalculation'
            : 'rank recalculation only (using existing PGV/TGV)';

        $this->info("Found {$totalUsers} users to process.");
        $this->info("Operation: {$operation}");

        if (!$this->confirm('Do you want to continue?', true)) {
            $this->info('Operation cancelled.');
            return CommandAlias::FAILURE;
        }

        $progressBar = $this->output->createProgressBar($totalUsers);
        $progressBar->start();

        $successCount = 0;
        $errorCount = 0;
        $errors = [];

        foreach ($users as $user) {
            // Each user processed in its own transaction
            try {
                DB::beginTransaction();

                if ($fullUpdate) {
                    $this->qualificationService->checkAndUpdateUserQualifications($user->id);
                } else {
                    $this->qualificationService->recalculateUserRank($user->id);
                }

                DB::commit();
                $successCount++;
            } catch (\Exception $e) {
                DB::rollBack();
                $errorCount++;
                $errors[] = "User ID {$user->id}: " . $e->getMessage();
                // Continue processing other users
            }
            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine(2);

        $this->info("✓ Processing completed!");
        $this->info("  Success: {$successCount} users");
        if ($errorCount > 0) {
            $this->warn("  Errors: {$errorCount} users");
            if ($errorCount <= 10) {
                // Only show errors if there are 10 or fewer
                foreach ($errors as $error) {
                    $this->error("    - {$error}");
                }
            } else {
                $this->warn("    (Too many errors to display individually)");
            }
        }

        return CommandAlias::SUCCESS;
    }
}

