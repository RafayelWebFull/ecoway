<?php

namespace App\Repository;

interface PromotionBranchRepositoryInterface extends BaseRepositoryInterface
{
    public function createBranch(int $promotionId, array $data);

    public function deleteBranch(int $promotionId, int $branchId);
}
