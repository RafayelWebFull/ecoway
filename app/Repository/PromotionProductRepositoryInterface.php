<?php

namespace App\Repository;

use Closure;

interface PromotionProductRepositoryInterface extends BaseRepositoryInterface
{
    public function createProduct(int $promotionId, array $data);

    public function deleteProduct(int $promotionId, int $productColorId);

    public function canUsePromotionProduct(Closure $query, int $productColorId);

    public function getProductWithHighPriorityPromotion(array $condition);

    public function deletePromotionProducts(int $promotionId);
}
