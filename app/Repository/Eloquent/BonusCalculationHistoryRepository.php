<?php

namespace App\Repository\Eloquent;

use App\Models\BonusCalculationHistory;
use App\Repository\BonusCalculationHistoryRepositoryInterface;

final class BonusCalculationHistoryRepository extends BaseRepository implements BonusCalculationHistoryRepositoryInterface
{
    public function __construct(
        BonusCalculationHistory $model
    ) {
        parent::__construct($model);
    }
}
