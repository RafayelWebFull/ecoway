<?php

namespace App\Services;

use App\Formatters\Interfaces\GetPeriodListRequestFormatterInterface;
use App\Jobs\ExportPeriodJob;
use App\Repository\PeriodRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final readonly class PeriodService
{
    public function __construct(
        private PeriodRepositoryInterface $periodRepository,
        private GetPeriodListRequestFormatterInterface $getPeriodListRequestFormatter,
        private UserRepositoryInterface $userRepository,
    ) {}

    public function getPeriodList(array $filters): LengthAwarePaginator|false
    {
        try {
            $adminId = $this->userRepository->firstWhere(['ssid' => config('transactionInfo.user_ssid')])->id;
            $formatedFilters = ($this->getPeriodListRequestFormatter)($filters);
            return $this->periodRepository->getPeriodList($formatedFilters, $adminId);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function exportPeriods(): bool
    {
        try {
            $user = auth()->user();
            dispatch(new ExportPeriodJob($user))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function updatePeriod(array $data, int $periodId): bool
    {
        try {
            DB::beginTransaction();
            $this->periodRepository->updateWhere(['id' => $periodId], $data);
            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollback();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getCurrentPeriodDate(): false|object
    {
        try {

            return $this->periodRepository->getCurrentPeriod();
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }
}
