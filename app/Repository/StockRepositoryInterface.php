<?php

namespace App\Repository;

use App\Formatters\Interfaces\GetBranchStockBalanceRequestFormatterInterface;
use App\Formatters\Interfaces\GetProductFromBranchStockRequestFormatterInterface;
use App\Formatters\Interfaces\GetProductsFromGeneralRequestFormatterInterface;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

interface StockRepositoryInterface extends BaseRepositoryInterface
{
    public function getProductsFromGeneral(
        GetProductsFromGeneralRequestFormatterInterface $formatedFilters
    ): LengthAwarePaginator;

    public function getProductsForStockOrder(string $languageCode, string $numberOrName): object;

    public function restoreProductColorStock(array $productColorIds): int;

    public function getProductsForBranchOrder(int $branchId, string $languageCode, string $numberOrName, int $branchStockType, User $orderUser): object;

    public function getBranchStockBalances(
        GetBranchStockBalanceRequestFormatterInterface $formatedFilters,
        int $branchId,
    ): LengthAwarePaginator;

    public function getBranchStockBalancesForExport(
        GetBranchStockBalanceRequestFormatterInterface $formattedFilters,
        int $branchId,
    ): object;

    public function getProductsFromBranchStock(
        GetProductFromBranchStockRequestFormatterInterface $formattedFilters
    ): LengthAwarePaginator;

    public function getProductsFromBranchStockForExport(
        GetProductFromBranchStockRequestFormatterInterface $formattedFilters
    ): object;

    public function findSelectedStock(int $type, int $productColorId, int $userId = null): object;
}
