<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\FileReaderService;
use App\Services\UserPeriodHistoryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

final class GetUserPeriodTreeFromZipCommand extends Command
{
    protected $signature = 'user-period-histories:get-from-zip';

    protected $description = 'Get Last Periods User Tree From Zip';

    public function __construct(
        private readonly FileReaderService $fileReaderService,
        private readonly UserPeriodHistoryService $userPeriodHistoryService
    )
    {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $historyZipFiles = Storage::disk('period_trees')->allFiles();
            $progressBar = $this->output->createProgressBar();
            $progressBar->setMaxSteps(count($historyZipFiles));
            $progressBar->start();
            DB::beginTransaction();
            foreach ($historyZipFiles as $zipFile) {
                $periodId = (int)explode('_', $zipFile)[0];
                $periodHistoryData = $this->fileReaderService->readJsonFromZip(Storage::disk('period_trees')->path($zipFile));

                if($periodHistoryData->getStatusCode() === 200) {
                    $periodHistoryData = json_decode($periodHistoryData->getContent(), true);
                    $this->userPeriodHistoryService->saveHistory($periodId, $periodHistoryData);
                }
                $progressBar->advance();
            }
            DB::commit();
            $progressBar->finish();
            echo PHP_EOL;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e->getMessage());
        }

        return 0;
    }
}
