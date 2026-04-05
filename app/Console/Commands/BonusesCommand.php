<?php

namespace App\Console\Commands;

use App\Jobs\CreateNewPeriodNotificationJob;
use App\Services\BonusCalculationService;
use App\Services\BonusService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class BonusesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'bonus:calculate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Start Check Period Bonuses';

    public function __construct(
        private readonly BonusService $bonusService,
        private readonly BonusCalculationService $bonusCalculationService,
    ) {
        parent::__construct();
    }

    public function handle(): void
    {
        $this->removeRetiredUsers();

        Log::channel('bonus')->info('Starting bonus calculation process at '.now());

        DB::transaction(function () {
            $this->closeCurrentPeriod();
            $this->savePeriodInMongo();
            $this->saveWalletHistory();
            $this->calculateBonuses();
            $this->resetUserStats();
            $this->finalizePeriod();
        });

        Log::channel('bonus')->info('Bonus calculation process completed at '.now());
    }

    private function removeRetiredUsers(): void
    {
        try {
            Log::channel('bonus')->info('Executing users:remove-retired');
            Artisan::call('users:remove-when-retired');
        } catch (\Exception $e) {
            Log::channel('bonus')->error('Failed to execute users:remove-when-retired: '.$e->getMessage());
        }
    }

    private function closeCurrentPeriod(): void
    {
        Log::channel('bonus')->info('Step 1: Closing current period at '.now());
        $this->bonusService->endCurrentPeriod();
        $this->bonusCalculationService->createBonusCalculationHistory();
    }

    private function savePeriodInMongo(): void
    {
        Log::channel('bonus')->info('Step 2: Saving current period in MongoDB at '.now());
        try {
            Artisan::call('users:save-current-period-tree');
        } catch (\Exception $e) {
            Log::channel('bonus')->error('Failed to execute users:save-current-period-tree: '.$e->getMessage());
        }
    }

    private function saveWalletHistory(): void
    {
        Log::channel('bonus')->info('Step 3: Saving users wallets history at '.now());
        $this->bonusService->saveHistory();
    }

    private function calculateBonuses(): void
    {
        Log::channel('bonus')->info('Step 4: Calculating user bonuses at '.now());
        $this->bonusService->startCalculateBonus();

        try {
            Log::channel('bonus')->info('Executing users:set-retired');
            Artisan::call('users:set-retired');
        } catch (\Exception $e) {
            Log::channel('bonus')->error('Failed to execute users:set-retired: '.$e->getMessage());
        }
    }

    private function resetUserStats(): void
    {
        Log::channel('bonus')->info('Step 5: Resetting user stats at '.now());
        DB::update('UPDATE users SET rank_id = 0, point = 0');
        DB::update('UPDATE user_qualifications SET pgv = 0, tgv = 0');
    }

    private function finalizePeriod(): void
    {
        Log::channel('bonus')->info('Finalizing period setup at '.now());
        $this->bonusCalculationService->updateBonusCalculationHistory();
        dispatch(new CreateNewPeriodNotificationJob())->onQueue('notifications');
        $this->bonusCalculationService->unblockForAllUsers();
        $this->bonusService->setNewPeriodParametersForUsers();
    }
}
