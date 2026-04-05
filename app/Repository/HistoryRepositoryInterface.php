<?php

declare(strict_types=1);

namespace App\Repository;

interface HistoryRepositoryInterface extends BaseRepositoryInterface
{
    public function getUserPeriodsCnt(int $userId): int;

    public function getUserHistoriesCountForSpecificPeriods(int $userId, array $periodIds): int;

    public function checkUserActivePeriod(int $userId): bool;

    public function getUserPeriodHistory(int $userId, array $userPeriodIds): object;

    public function saveCurrentHistory(int $periodId, int $successPoint): void;

    public function getBestRank(int $userId): ?int;

    public function getLastPeriodPV(int $userId): string;

    public function getUserMentorPeriodHistory(int $userId, array $filters);

    public function getActiveChildrenCount(int $userSsid, ?object $period, float $activePoint, bool $isNewChildren): int;
}
