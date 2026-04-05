<?php

declare(strict_types=1);

namespace App\Repository;

use App\Formatters\Interfaces\GetPeriodListRequestFormatterInterface;
use App\Models\Period;
use Illuminate\Pagination\LengthAwarePaginator;

interface PeriodRepositoryInterface extends BaseRepositoryInterface
{
    public function getCurrentPeriod(): object;

    public function getLastPeriodIds(int $periodsCnt): array;

    public function getLastPeriodId(): int;

    public function getCurrentPeriodStartDate(): string;

    public function getUserPeriodIds($userCreatedAt): array;

    public function getPeriodForDates(string $createdDate): ?object;

    public function getPeriods(): object;

    public function endCurrentPeriod(): int;

    public function createNewPeriod(): Period;

    public function getPeriodList(GetPeriodListRequestFormatterInterface $formatedFilters, int $adminId): LengthAwarePaginator;

    public function getPeriodsForExport(int $adminId): object;

    public function getLastCompletedPeriodId(): int;

    public function updateCurrentPeriodCompletedStatus(): int;

    public function getNextPeriodId(int $periodId): ?int;
}
