<?php

namespace App\Traits;

use App\Repository\ProductRepositoryInterface;
use App\Repository\PromotionProductRepositoryInterface;
use App\Repository\StockRepositoryInterface;

trait CheckPromotionForProduct
{
    protected function canUsePromotionForProduct(int $productColorId, bool $isHasActivePromotion = true, $orderUser = null)
    {

        $promotionProductRepository = app(PromotionProductRepositoryInterface::class);
        $stockRepository = app(StockRepositoryInterface::class);
        $productRepository = app(ProductRepositoryInterface::class);
        $authUser = auth()->user();
        if(!$orderUser) {
            $query = $productRepository->getPromotionForProducts($authUser);
        } else {
            $query = $stockRepository->getPromotionForProducts($authUser->id, $orderUser);
        }

        if ($isHasActivePromotion) {
            $ifExistsPromotion = $promotionProductRepository->canUsePromotionProduct($query, $productColorId);
            if ($ifExistsPromotion) {
                $promotionProductInfo = $promotionProductRepository->getProductWithHighPriorityPromotion(['product_colors_id' => $productColorId]);
            }
        }

        return $promotionProductInfo ?? null;
    }
}
