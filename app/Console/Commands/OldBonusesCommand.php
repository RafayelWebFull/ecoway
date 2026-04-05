<?php

namespace App\Console\Commands;

use App\Enums\BonusCacheKey;
use App\Jobs\CreateNewPeriodNotificationJob;
use App\Models\User;
use App\Repository\Eloquent\UserRepository;
use App\Repository\UserRepositoryInterface;
use App\Services\BonusCalculationService;
use App\Services\BonusService;
use App\Services\OldBonusService;
use App\Services\UserService;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class OldBonusesCommand extends Command
{
    public function __construct(
        private readonly BonusService $bonusService,
        private readonly BonusCalculationService $bonusCalculationService,
    ) {
        parent::__construct();
    }

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'old-bonus:start';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Calculates and finalizes bonuses, retires users, saves history to MongoDB, and prepares the system for a new bonus period.';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $startTime = microtime(true);

        ini_set('memory_limit', '-1');

        $this->setupBonusProcessCache();
        $this->setupMonthlyBonusLog();

        Log::channel('bonus')->debug('Starting bonus command execution...');
        Log::channel('bonus')->debug('Running main process for bonus calculation.');
        $this->runProcess();

        Cache::forever(BonusCacheKey::END_TIME->value, now());
        Cache::forever(BonusCacheKey::PROCESSED_COUNT->value, Cache::get(BonusCacheKey::USERS_COUNT->value));
        Log::channel('bonus')->debug('bonus:done');
        $endTime = microtime(true);
        $duration = $endTime - $startTime;
        Log::channel('bonus')->info('Command executed in '.$duration.' seconds.');
    }

    private function runProcess(): void
    {
        try {
            $this->backupDatabase('before_bonus');

            Log::channel('bonus')->debug('Saving current user structure snapshot to MongoDB...');
            $this->savePeriodInMongo();

            DB::transaction(function () {
                Log::channel('bonus')->debug('Removing users marked as ready to retire...');
                Artisan::call('users:remove-when-retired');

                Log::channel('bonus')->debug('Closing current bonus period and archiving history...');
                $this->closeCurrentPeriod();

                Log::channel('bonus')->debug('Fetching users with qualifications and parent relations for bonus processing...');
                $users = User::with(['child', 'qualification'])->whereNotNull('parent_ssid')->latest()->get();
                Cache::forever(BonusCacheKey::USERS_COUNT->value, $users->count());
                Cache::forever(BonusCacheKey::PROCESSED_COUNT->value, 0);

                Log::channel('bonus')->debug('Saving user bonus data to history...');
                (new OldBonusService())->addToHistory($users);

                foreach ($users as $index => $user) {
                    Cache::forever(BonusCacheKey::PROCESSED_COUNT->value, $index + 1);
                    Log::channel('bonus')->debug("Processing bonuses for user ID: {$user->id}");
                    (new OldBonusService())->startCheckBonuses($user);
                }

                Log::channel('bonus')->debug('Calculating Elite Leader Bonus across all users...');
                (new OldBonusService())->eliteLeaderBonus();

                Log::channel('bonus')->debug('Setting retired status for eligible users...');
                Artisan::call('users:set-retired');

                Log::channel('bonus')->debug('Update All Users Children Count...');
                Artisan::call('users:update-user-children-count-after-bonus-calculation-command');

                Log::channel('bonus')->debug('Recalculate All Users Positions...');
                Artisan::call('users:recalculate-users-positions');

                Log::channel('bonus')->debug('Resetting PGV and TGV metrics for all users...');
                DB::update('UPDATE users SET rank_id = 0, point = 0 WHERE 1;');
                DB::update('UPDATE user_qualifications SET pgv = 0, tgv = 0, new_follower_count = 0, active_follower_count = 0 WHERE 1');

                $this->finalizePeriod();
            });

            $this->backupDatabase('after_bonus');
        } catch (Exception $e) {
            report($e);

            Cache::forever(BonusCacheKey::IS_FAILED->value, true);

            Log::channel('bonus')->debug('Bonus calculation failed');
            Log::channel('bonus')->debug($e->getTraceAsString());
            Log::channel('bonus')->debug($e->getMessage().' File: '.$e->getFile().' Line: '.$e->getLine().' Code: '.$e->getCode());

            return;
        }
    }

    private function closeCurrentPeriod(): void
    {
        $this->bonusService->endCurrentPeriod();
        $this->bonusCalculationService->createBonusCalculationHistory();
    }

    private function savePeriodInMongo(): void
    {
        Artisan::call('users:save-current-period-tree');
    }

    private function finalizePeriod(): void
    {
        Log::channel('bonus')->info('Finalizing bonus period at ' . now());

        Log::channel('bonus')->debug('Updating bonus calculation history...');
        $this->bonusCalculationService->updateBonusCalculationHistory();

        Log::channel('bonus')->debug('Dispatching new period notification job to notifications queue...');
        dispatch(new CreateNewPeriodNotificationJob())->onQueue('notifications');

        Log::channel('bonus')->debug('Unblocking all users for the new period...');
        $this->bonusCalculationService->unblockForAllUsers();

        Log::channel('bonus')->debug('Setting new period parameters for all users...');
        $this->bonusService->setNewPeriodParametersForUsers();

        Log::channel('bonus')->info('Bonus period finalized successfully at ' . now());
    }

    protected function setupMonthlyBonusLog(): void
    {
        $logDir = storage_path('logs');

        // Format: bonus_YYYY_MM_DD.log
        $currentLogFile = $logDir . '/bonus_' . date('Y_m_d') . '.log';

        // Cleanup: Keep only last 5 months of bonus logs
        $allLogs = glob($logDir . '/bonus_*.log');

        // Sort logs by date descending
        usort($allLogs, function ($a, $b) {
            return strcmp($b, $a); // newer first
        });

        // Keep only first 5, delete the rest
        $logsToDelete = array_slice($allLogs, 5);
        foreach ($logsToDelete as $oldLog) {
            @unlink($oldLog);
        }

        // Override Laravel logging config dynamically
        config(['logging.channels.bonus.path' => $currentLogFile]);
    }

    protected function setupBonusProcessCache(): void
    {
        Cache::forever(BonusCacheKey::USERS_COUNT->value, 0);
        Cache::forever(BonusCacheKey::START_TIME->value, now());
        Cache::forever(BonusCacheKey::PROCESSED_COUNT->value, 0);
        Cache::forever(BonusCacheKey::IS_IN_PROCESS->value, true);
        Cache::forever(BonusCacheKey::IS_FAILED->value, false);
        Cache::forever(BonusCacheKey::END_TIME->value, null);
    }

    private function backupDatabase(string $label): void
    {
        $database = env('DB_DATABASE');
        $username = env('DB_USERNAME');
        $password = env('DB_PASSWORD');
        $host = env('DB_HOST', '127.0.0.1');

        $backupDir = storage_path('app/bonus_calculation_backups');

        if (!file_exists($backupDir)) {
            mkdir($backupDir, 0777, true);
        }

        $filename = $backupDir . '/' . $label . '_db_backup_' . now()->format('Y_m_d_His') . '.sql';

        $command = "mysqldump -u{$username} -p'{$password}' -h{$host} {$database} > {$filename}";

        $output = null;
        $result = null;
        exec($command, $output, $result);

        if ($result !== 0) {
            Log::channel('bonus')->error('Database backup failed. Output: ' . implode("\n", $output));
            throw new \RuntimeException("Database backup failed.");
        }

        Log::channel('bonus')->info('Database backup created at ' . $filename);
    }
}
