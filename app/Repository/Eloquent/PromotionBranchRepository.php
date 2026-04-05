<?php

namespace App\Repository\Eloquent;

use App\Models\PromotionBranch;
use App\Repository\PromotionBranchRepositoryInterface;

final class PromotionBranchRepository extends BaseRepository implements PromotionBranchRepositoryInterface
{
    public function __construct(PromotionBranch $model)
    {
        parent::__construct($model);
    }

    public function createBranch(int $promotionId, array $data)
    {
        $data['promotion_id'] = $promotionId;
        return $this->model->create($data);
    }

    public function deleteBranch(int $promotionId, int $branchId)
    {
        return $this->model->where('promotion_id', $promotionId)->where('branch_id', $branchId)->delete();
    }
}
