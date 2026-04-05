<?php

namespace App\Repository;

use App\Models\Promotion;

interface PromotionRepositoryInterface extends BaseRepositoryInterface
{
    public function getAll();

    public function getById(int $id): ?Promotion;

    public function getUpdatedPromotion(int $id, array $data): ?Promotion;

    public function getPromotionByIdWithTranslation(int $id, string $languageCode);

    public function syncProducts(int $promotionId, array $products);

    public function syncBranches(int $promotionId, array $branchRestriction);

    public function getPromotionWithProducts(object $user, string $languageCode);

    public function getPromotionWIthProductStock(int $id);
}
