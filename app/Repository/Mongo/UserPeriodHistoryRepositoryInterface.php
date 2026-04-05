<?php

namespace App\Repository\Mongo;

use App\Formatters\Interfaces\GetUserWithChildrenRequestFormatterInterface;

interface UserPeriodHistoryRepositoryInterface extends MongoBaseRepositoryInterface
{
    public function getUserWithChildrenFromArchive(
        array $filters,
        GetUserWithChildrenRequestFormatterInterface $formattedFilters,
        $userSsid,
        $periodStartDate,
        array $childrenSsids,
    ): object;

    public function getUserWithChildrenForExportInArchive(
        GetUserWithChildrenRequestFormatterInterface $formatedFilters,
        int $userSsid,
        array $filters,
        $periodStartDate,
        array $childrenSsids,
    ): object;
}
