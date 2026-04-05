<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\StockOrderProductColor;
use App\Repository\StockOrderProductColorRepositoryInterface;

final class StockOrderProductColorRepository extends BaseRepository implements StockOrderProductColorRepositoryInterface
{
    public function __construct(
        StockOrderProductColor $model
    ) {
        parent::__construct($model);
    }

    public function getStockOrderProductColor(int $stockOrderId, int $stockId): ?object
    {
        return $this->model
            ->where('stock_order_id', $stockOrderId)
            ->where('stock_id', $stockId)
            ->first();
    }
}
