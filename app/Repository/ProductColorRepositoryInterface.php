<?php

declare(strict_types=1);

namespace App\Repository;

use App\Formatters\Interfaces\GetArchivedProductFilterRequestFormatterInterface;
use App\Formatters\Interfaces\GetStockAnalyticsRequestFormatterInterface;
use App\Formatters\Interfaces\ProductFilterRequestFormatterInterface;
use App\Formatters\Interfaces\ProductRequestFormaterInterface;
use Closure;
use Illuminate\Pagination\LengthAwarePaginator;

interface ProductColorRepositoryInterface extends BaseRepositoryInterface
{

    public function isCodeExists(string $uniqueCode): bool;

    public function getSpecificColor(ProductRequestFormaterInterface $filters, Closure $query = null);

    public function getProductsForAdmin(ProductFilterRequestFormatterInterface $formatedFilters): LengthAwarePaginator;

    public function archiveProductColor(array $productColorIds): int;

    public function getArchivedProducts(
        GetArchivedProductFilterRequestFormatterInterface $formatedFilters
    ): LengthAwarePaginator;

    public function restoreProductColor(array $productColorIds): int;

    public function deleteProductColor(array $productColorIds): int;

    public function getSelectedProductColorsForArchive(ProductFilterRequestFormatterInterface $formatedFilters): array;

    public function getArchivedProductsForAction(GetArchivedProductFilterRequestFormatterInterface $formatedFilters): array;

    public function getForCreateProducts(string $languageCode, string $numberOrName);

    public function getById(int $productColorId): object;

    public function getProductsForUpdateOrderFromStock(
        int $userId,
        ?int $branchId,
        string $productCodeOrName,
        string $orderAvailabilityTypeField,
        int $stockType,
        string $languageCode,
        array $currentProducts,
    );

    public function getProductsForStockAnalytics(
        GetStockAnalyticsRequestFormatterInterface $filters
    ): LengthAwarePaginator;

    public function getStockAnalyticsForExport(GetStockAnalyticsRequestFormatterInterface $filters): object;

    public function getProductsForStockAnalyticsFilter(string $languageCode): object;

    public function getStockAnalyticsWithCurrency(
        GetStockAnalyticsRequestFormatterInterface $filters
    ): LengthAwarePaginator;

    public function findByCodeWithTrashed(string $code): object;

    public function searchProductsForPromotion(
        string $productCodeOrName,
        string $languageCode,
    );

    public function getProductsForPromotion(int $productColorId);
}
