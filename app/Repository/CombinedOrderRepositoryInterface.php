<?php

namespace App\Repository;

use App\Formatters\Interfaces\GetCombinedOrderRequestFormatterInterface;
use App\Formatters\Interfaces\GetCombinedOrdersForDeliveryAccountRequestFormatterInterface;
use Illuminate\Pagination\LengthAwarePaginator;

interface CombinedOrderRepositoryInterface extends BaseRepositoryInterface
{
    public function getCombinedOrders(
        GetCombinedOrderRequestFormatterInterface $formatedFilters,
        ?int $branchId = null,
    ): LengthAwarePaginator;

    public function getCombinedOrderByFilterExport(GetCombinedOrderRequestFormatterInterface $formatedFilters);

    public function getSingleCombinedOrder(int $combinedOrderId): object;

    public function getSelectedOrdersForChangeStatus(
        GetCombinedOrderRequestFormatterInterface $formatedFilters,
        ?int $branchId = null,
    ): array;

    public function getCombinedOrdersWithSingle(array $combinedOrderIds): object;

    public function getCombinedOrdersForDeliveryAccount(
        GetCombinedOrdersForDeliveryAccountRequestFormatterInterface $formatedFilters,
        int $deliveryId,
        array $multipleOrderNumbers
    ): object;

    public function getDeliveryAccountCombinedOrdersForExport(
        GetCombinedOrdersForDeliveryAccountRequestFormatterInterface $formatedFilters,
        int $deliveryId,
        array $multipleOrderNumbers
    ): object;
}
