<?php

declare(strict_types=1);

namespace App\Repository;

use App\Formatters\Interfaces\GetActivityRequestFormatterInterface;

interface AccountActivityRepositoryInterface extends BaseRepositoryInterface
{
    public function getActivities(GetActivityRequestFormatterInterface $formatedFilters, ?array $roleIds = []): object;

    public function getActivitiesForOrder(int $orderId): object;
}
