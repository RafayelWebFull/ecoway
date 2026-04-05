<?php

namespace App\Repository\Eloquent;

use App\Models\PromotionProduct;
use App\Repository\PromotionProductRepositoryInterface;
use Closure;

final class PromotionProductRepository extends BaseRepository implements PromotionProductRepositoryInterface
{
    public function __construct(PromotionProduct $model)
    {
        parent::__construct($model);
    }

    public function createProduct(int $promotionId, array $data)
    {
        $data['promotion_id'] = $promotionId;
        return $this->model->create($data);
    }

    public function deleteProduct(int $promotionId, int $productColorId) {
        return $this->model->where('promotion_id', $promotionId)->where('product_colors_id', $productColorId)->delete();
    }

    public function canUsePromotionProduct(Closure $query, int $productColorId) {
        return $this->model->query()
            ->tap($query)
            ->where('product_colors_id', $productColorId)
            ->exists();
    }

    public function getProductWithHighPriorityPromotion(array $conditions) {
        {
            return $this->model->where($conditions)
                ->whereHas('promotion')
                ->with('promotion')
                ->orderBy(function ($query) {
                    $query->select('priority')
                        ->from('promotions')
                        ->whereColumn('promotions.id', 'promotion_products.promotion_id')
                        ->limit(1);
                }, 'asc')
                ->first();
        }
    }

    public function deletePromotionProducts(int $promotionId)
    {
        return $this->model->where('promotion_id', $promotionId)->delete();
    }
}
