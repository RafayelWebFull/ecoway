<?php

namespace App\Repository\Eloquent;

use App\Models\ProductColorTranslationHistory;
use App\Repository\ProductColorTranslationHistoryRepositoryInterface;

final class ProductColorTranslationHistoryRepository extends BaseRepository implements ProductColorTranslationHistoryRepositoryInterface
{
    public function __construct(
        ProductColorTranslationHistory $model
    ) {
        parent::__construct($model);
    }
}
