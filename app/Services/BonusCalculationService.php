<?php

namespace App\Services;

use App\Enums\BonusCalculationStatusEnum;
use App\Jobs\BonusCalculationStartJob;
use App\Repository\BonusCalculationHistoryRepositoryInterface;
use App\Repository\PeriodRepositoryInterface;
use App\Repository\UserSettingsRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

final readonly class BonusCalculationService
{
    public function __construct(
        private BonusCalculationHistoryRepositoryInterface $bonusCalculationHistoryRepository,
        private PeriodRepositoryInterface $periodRepository,
        private UserSettingsRepositoryInterface $userSettingsRepository,
    ) {}

    public function startCalculation(): bool
    {
        try {
            dispatch(new BonusCalculationStartJob())->onQueue('bonus-calculation');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function createBonusCalculationHistory(): void
    {
        try {
            $periodId = $this->periodRepository->getLastPeriodId();
            $this->bonusCalculationHistoryRepository->create([
                'period_id' => $periodId,
            ]);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function updateBonusCalculationHistory(): void
    {
        try {
            $periodId = $this->periodRepository->getLastPeriodId();
            $this->bonusCalculationHistoryRepository->updateWhere(
                ['period_id' => $periodId],
                ['status' => BonusCalculationStatusEnum::CALCULATED->value]
            );
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function unblockForAllUsers(): void
    {
        try {
            $this->userSettingsRepository->updateWhereNotIn(
                'id',
                [],
                ['is_closed_for_bonus_calculation' => false]
            );
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function startCalculationJob(): void
    {
        $this->userSettingsRepository->closeForCalculating();
        Artisan::call('old-bonus:start');
    }
}
