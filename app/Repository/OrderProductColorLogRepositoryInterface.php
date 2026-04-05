<?php

declare(strict_types=1);

namespace App\Repository;

use App\Formatters\Interfaces\GetStockAnalyticsRequestFormatterInterface;

interface OrderProductColorLogRepositoryInterface extends BaseRepositoryInterface
{
    public function updateOrderProducts(array $data): void;

    public function deleteProductColors(array $data, int $orderId): void;

    public function getOrderAmount(int $orderId): float;

    public function getOrderPoint(int $orderId): float;

    public function getStockAnalyticsWithCurrency(GetStockAnalyticsRequestFormatterInterface $filters, int $languageId): array;

    public function getStockAnalyticsWithCurrencyForExport(
        GetStockAnalyticsRequestFormatterInterface $filters,
        int $languageId
    ): array;

    public function buildStockAnalyticsQuery(
        GetStockAnalyticsRequestFormatterInterface $filters,
        int $languageId
    ): array;
}
