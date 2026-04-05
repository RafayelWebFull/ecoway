<?php

namespace App\Repository;

use App\Formatters\Interfaces\GetReturnProductOrderRequestFormatterInterface;
use Illuminate\Pagination\LengthAwarePaginator;

interface ReturnProductOrderRepositoryInterface extends BaseRepositoryInterface
{
    public function getBranchReturnProductOrders(
        GetReturnProductOrderRequestFormatterInterface $formatedFilters,
        int $branchId,
    ): LengthAwarePaginator;

    public function getReturnProductOrders(
        GetReturnProductOrderRequestFormatterInterface $formatedFilters
    ): LengthAwarePaginator;
}
