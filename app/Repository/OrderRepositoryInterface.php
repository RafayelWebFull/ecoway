<?php

declare(strict_types=1);

namespace App\Repository;

use App\Formatters\Interfaces\GetOrderListForAdminRequestFormatterInterface;
use App\Formatters\Interfaces\GetOrderListForPartnerRequestFormatterInterface;
use App\Formatters\Interfaces\GetOrdersForDeliveryAccountRequestFormatterInterface;
use Illuminate\Pagination\LengthAwarePaginator;

interface OrderRepositoryInterface extends BaseRepositoryInterface
{
    public function newQuery();

    public function checkUserHaveOrdered(int $userId): bool;

    public function getOrdersForPartner(
        GetOrderListForPartnerRequestFormatterInterface $filters,
        int $userId
    ): LengthAwarePaginator;

    public function getOrders(
        GetOrderListForAdminRequestFormatterInterface $filters,
        ?int $branchId = null
    ): LengthAwarePaginator;

    public function getSingleOrder(int $orderId, string $languageCode);

    public function createChangeOrderStatusHistory(object $order, int $status): object;

    public function getOrderListForCombine(int $orderNumber, ?int $branchId = null): object;

    public function checkActiveOrdersByRegion(int $localCountryRegionId): bool;

    public function getSelectedOrders(GetOrderListForAdminRequestFormatterInterface $filters): array;

    public function getOrdersByNumber(string $orderNumber, ?int $warehouseId = null): object;

    public function getUserNotCompletedOrdersCount(int $userId): int;

    public function getOrdersForDeliveryAccount(
        GetOrdersForDeliveryAccountRequestFormatterInterface $filters,
        int $deliveryId,
        array $multipleOrderNumbers
    ): LengthAwarePaginator;

    public function getSelectedOrdersForWithdraw(
        GetOrdersForDeliveryAccountRequestFormatterInterface $filters,
        int $deliveryId,
        array $multipleOrderNumbers
    ): array;

    public function getOrdersForDeliveryRequest(array $orderIds): object;

    public function getDeliveryOrders(
        GetOrdersForDeliveryAccountRequestFormatterInterface $filters,
    ): lengthAwarePaginator;

    public function getDeliveryOrdersForChangeStatus(
        GetOrdersForDeliveryAccountRequestFormatterInterface $filters,
        int $deliveryId,
    ): array;

    public function getDeliveryOrderForExport(GetOrdersForDeliveryAccountRequestFormatterInterface $filters): object;

    public function getProductPricedCount(GetOrderListForAdminRequestFormatterInterface $filters): int;

    public function setMainOrderForCombine(int $combinedOrderId, int $userId): ?int;

    public function updateCombinedOrderItems(array $orderIds, string $field, int $deliveryWithdrawRequestId): void;

    public function bulkUpdateField(array $orderIds, string $field, int $value): void;

    public function getCountWhereFieldSet(array $orderIds, string $withdrawField, string $withdrawRelation): int;

    public function filterCombinedOrdersForChangeStatus(array $orderIds): array;

    public function filterSingleOrdersForChangeStatus(array $orderIds): object;
}
