<?php

declare(strict_types=1);

namespace App\Repository;

use App\Formatters\Interfaces\GeneralStockTransactionRequestFormatterInterface;
use Illuminate\Pagination\LengthAwarePaginator;

interface ProductStockTransactionRepositoryInterface extends BaseRepositoryInterface
{
    public function getGeneralStockTransactions(
        GeneralStockTransactionRequestFormatterInterface $formatedFilters
    ): LengthAwarePaginator;

    public function getGeneralStockTransactionsForExport(
        GeneralStockTransactionRequestFormatterInterface $formattedFilters
    ): object;
}
