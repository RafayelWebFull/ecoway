<?php

namespace App\Services;

use App\Enums\BonusTypeEnum;
use App\Enums\Rank\RanksEnum;
use App\Enums\TransactionCurrencyTypeEnum;
use App\Enums\TransactionTypeEnum;
use App\Enums\WalletTypeEnum;
use App\Formatters\Interfaces\GetListOfBonusesRequestFormatterInterface;
use App\Jobs\ExportListOfBonuses;
use App\Repository\HistoryRepositoryInterface;
use App\Repository\PeriodRepositoryInterface;
use App\Repository\TransactionRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final readonly class BonusService
{
    private int $activePoint;

    private int $currentPeriodId;

    public function __construct(
        private PeriodRepositoryInterface $periodRepository,
        private HistoryRepositoryInterface $historyRepository,
        private TransactionRepositoryInterface $transactionRepository,
        private GetListOfBonusesRequestFormatterInterface $getListOfBonusesRequestFormatter,
    ) {
        $this->activePoint = config('ecoway-conf.success_point');
        $this->setCurrentPeriodId();
    }

    private function setCurrentPeriodId(): void
    {
        $this->currentPeriodId = $this->periodRepository->getLastPeriodId();
    }

    public function endCurrentPeriod(): void
    {
        $this->periodRepository->endCurrentPeriod();
    }

    public function saveHistory(): void
    {
        $this->historyRepository->saveCurrentHistory(
            $this->currentPeriodId,
            $this->activePoint
        );
    }

    public function startCalculateBonus(): void
    {
        DB::listen(function ($query) {
            Log::channel('bonus')->info(
                $query->sql,
                $query->bindings
            );
            Log::channel('bonus')->info(
                $query->time
            );
        });
        $this->calculatePersonalBonus();
        $this->calculateGFTBonus();
        $this->calculateMentorBonus();
        $this->calculateGroupBonus();
        $this->calculateDirectorBonus();
        $this->calculateTravelBonus();
        $this->calculateFastStartBonus();
        $this->calculateEliteLeaderBonus();
    }

    public function setNewPeriodParametersForUsers(): void
    {
        $this->periodRepository->updateCurrentPeriodCompletedStatus();
        $this->periodRepository->createNewPeriod();
    }

    //Todo calculate bonuses private functions

    private function calculatePersonalBonus(): void
    {
        try {
            DB::statement('CALL CalculateAllUserPersonalBonuses(?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $this->currentPeriodId,
                $this->activePoint,
                config('bonus.personal_bonus_percent'),
                TransactionTypeEnum::E_WALLET->value,
                WalletTypeEnum::GENERAL->value,
                TransactionCurrencyTypeEnum::CU->value,
                BonusTypeEnum::PERSONAL->value,
                BonusTypeEnum::PERSONAL->label(),
                config('transactionInfo.user_ssid'),
            ]);
        } catch (\Exception $e) {
            Log::channel('bonus')->error($e->getMessage());
        }
    }

    private function calculateGFTBonus(): void
    {
        try {
            DB::statement('CALL CalculateAllUserGftBonuses(?, ?, ?, ?, ?, ?, ?, ?)', [
                $this->currentPeriodId,
                $this->activePoint,
                TransactionTypeEnum::E_WALLET->value,
                WalletTypeEnum::BONUS->value,
                TransactionCurrencyTypeEnum::GFT->value,
                BonusTypeEnum::GIFT->value,
                BonusTypeEnum::GIFT->label(),
                config('transactionInfo.user_ssid'),
            ]);
        } catch (\Exception $e) {
            Log::channel('bonus')->error($e->getMessage());
        }
    }

    private function calculateMentorBonus(): void
    {
        try {
            DB::statement('CALL CalculateAllUserMentorBonuses(?, ?, ?, ?, ?, ?, ?, ?)', [
                $this->currentPeriodId,
                $this->activePoint,
                TransactionTypeEnum::E_WALLET->value,
                WalletTypeEnum::GENERAL->value,
                TransactionCurrencyTypeEnum::CU->value,
                BonusTypeEnum::MENTOR->value,
                BonusTypeEnum::MENTOR->label(),
                config('transactionInfo.user_ssid'),
            ]);
        } catch (\Exception $e) {
            Log::channel('bonus')->error($e->getMessage());
        }
    }

    private function calculateGroupBonus(): void
    {
        try {
            DB::statement('CALL CalculateAllUserGroupBonuses(?, ?, ?, ?, ?, ?, ?)', [
                $this->currentPeriodId,
                TransactionTypeEnum::E_WALLET->value,
                WalletTypeEnum::GENERAL->value,
                TransactionCurrencyTypeEnum::CU->value,
                BonusTypeEnum::GROUP->value,
                BonusTypeEnum::GROUP->label(),
                config('transactionInfo.user_ssid'),
            ]);
        } catch (\Exception $e) {
            Log::channel('bonus')->error($e->getMessage());
        }
    }

    private function calculateDirectorBonus(): void
    {
        try {
            DB::statement('CALL CalculateAllUserDirectorBonuses(?, ?, ?, ?, ?, ?, ?)', [
                $this->currentPeriodId,
                TransactionTypeEnum::E_WALLET->value,
                WalletTypeEnum::GENERAL->value,
                TransactionCurrencyTypeEnum::CU->value,
                BonusTypeEnum::DIRECTOR->value,
                BonusTypeEnum::DIRECTOR->label(),
                config('transactionInfo.user_ssid'),
            ]);
        } catch (\Exception $e) {
            Log::channel('bonus')->error($e->getMessage());
        }
    }

    private function calculateTravelBonus(): void
    {
        try {
            $currentPeriod = $this->periodRepository->getCurrentPeriod();
            $prevPeriodId = $currentPeriod->id - 1;

            DB::statement('CALL CalculateAllUserTravelBonuses(?, ?, ?, ?, ?, ?, ?, ?)', [
                $this->currentPeriodId,
                $prevPeriodId,
                TransactionTypeEnum::E_WALLET->value,
                WalletTypeEnum::TRAVEL->value,
                TransactionCurrencyTypeEnum::CU->value,
                BonusTypeEnum::TRAVEL->value,
                BonusTypeEnum::TRAVEL->label(),
                config('transactionInfo.user_ssid'),
            ]);
        } catch (\Exception $e) {
            Log::channel('bonus')->error($e->getMessage());
        }
    }

    private function calculateFastStartBonus(): void
    {
        try {
            DB::statement('CALL CalculateAllUserFastStartBonuses(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $this->currentPeriodId,
                config('bonus.fast_start_bonus'),
                TransactionTypeEnum::E_WALLET->value,
                WalletTypeEnum::GENERAL->value,
                TransactionCurrencyTypeEnum::CU->value,
                BonusTypeEnum::FAST_START->value,
                BonusTypeEnum::FAST_START->label(),
                config('transactionInfo.user_ssid'),
                config('bonus.higher_d'),
                config('bonus.fast_start_min_periods'),
                config('bonus.fast_start_max_periods'),
            ]);
        } catch (\Exception $e) {
            Log::channel('bonus')->error($e->getMessage());
        }
    }

    private function calculateEliteLeaderBonus(): void
    {
        try {
            $period = $this->periodRepository->getCurrentPeriod();

            DB::statement('CALL CalculateAllUserEliteLeaderBonuses(?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $this->currentPeriodId,
                RanksEnum::ELITE_LEADER1_ID->value,
                TransactionTypeEnum::E_WALLET->value,
                WalletTypeEnum::GENERAL->value,
                TransactionCurrencyTypeEnum::CU->value,
                BonusTypeEnum::ELITE_LEADER->value,
                BonusTypeEnum::ELITE_LEADER->label(),
                config('transactionInfo.user_ssid'),
                $period->budget ?? config('bonus.period_budget'),
            ]);
        } catch (\Exception $e) {
            Log::channel('bonus')->error($e->getMessage());
        }
    }

    public function getIncomeInPeriod(array $data): false|array
    {
        try {
            $userId = auth()->id();
            $periodId = $data['period_id'] ?? $this->periodRepository->getCurrentPeriod()->id;
            $bonusData = [];
            foreach (BonusTypeEnum::cases() as $type) {
                $bonusData['bonuses'][$type->value] = $this->transactionRepository->getBonusesByPeriod($userId, $periodId, $type->value);
            }
            $bonusData['history'] = $this->historyRepository->firstWhere([
                'period_id' => $periodId,
                'user_id' => $userId,
            ]);

            return $bonusData;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getListOfBonuses(array $filters): object|false
    {
        try {
            $userId = auth()->id();
            $formatedFilters = ($this->getListOfBonusesRequestFormatter)($filters);
            $periodId = $formatedFilters->getPeriodId() ?? $this->periodRepository->getCurrentPeriod()->id;

            return $this->transactionRepository->getListOfBonuses($formatedFilters, $periodId, $userId);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function exportListOfBonuses(array $filters): bool
    {
        try {
            $formattedFilters = ($this->getListOfBonusesRequestFormatter)($filters);
            $periodId = $formattedFilters->getPeriodId() ?? $this->periodRepository->getCurrentPeriod()->id;
            $user = auth()->user();
            dispatch(new ExportListOfBonuses($periodId, $user))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }
}
