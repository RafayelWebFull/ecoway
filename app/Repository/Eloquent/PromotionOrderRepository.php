<?php

namespace App\Repository\Eloquent;

use App\Models\PromotionOrder;
use App\Repository\PromotionOrderRepositoryInterface;

final class PromotionOrderRepository extends BaseRepository implements PromotionOrderRepositoryInterface
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        PromotionOrder $model
    )
    {
        parent::__construct($model);
    }
}
