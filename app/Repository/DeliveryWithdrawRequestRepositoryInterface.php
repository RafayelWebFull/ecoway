<?php

namespace App\Repository;

use App\Formatters\Interfaces\GetDeliveryWithdrawRequestRequestFormatterInterface;
use Illuminate\Pagination\LengthAwarePaginator;

interface DeliveryWithdrawRequestRepositoryInterface extends BaseRepositoryInterface
{

    public function getDeliveryWithdrawRequests(
        GetDeliveryWithdrawRequestRequestFormatterInterface $filters,
        string $withField,
    ): LengthAwarePaginator;

    public function deliveryWithdrawRequestForExport(
        GetDeliveryWithdrawRequestRequestFormatterInterface $filters,
        string $withField,
    ): object;

    public function getActiveDeliveryRequests(?int $deliveryId, int $receiver, int $type): object;
}
