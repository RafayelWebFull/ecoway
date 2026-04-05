<?php

declare(strict_types=1);

namespace App\Repository;

interface StockOrderProductColorRepositoryInterface extends BaseRepositoryInterface
{
    public function getStockOrderProductColor(int $stockOrderId, int $stockId): ?object;
}
