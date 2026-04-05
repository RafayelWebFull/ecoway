<?php

namespace App\Repository;

use App\Formatters\Interfaces\GetStockOrderRequestFormatterInterface;
use Illuminate\Pagination\LengthAwarePaginator;

interface StockOrderRepositoryInterface extends BaseRepositoryInterface
{
    public function getStockOrders(
        GetStockOrderRequestFormatterInterface $formatedFilters
    ): LengthAwarePaginator;

    public function getStockOrdersForExport(GetStockOrderRequestFormatterInterface $formatedFilters): object;

    public function getSingleStockOrder(int $stockOrderId, ?string $languageCode): object;

    public function getStockOrderProductColor(int $stockId): object;
}
