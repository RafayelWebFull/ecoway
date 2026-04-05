<?php

namespace App\Repository\Eloquent;

use App\Models\PromotionTranslation;
use App\Repository\PromotionTranslationRepositoryInterface;

final class PromotionTranslationRepository extends BaseRepository implements PromotionTranslationRepositoryInterface
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        PromotionTranslation $model
    )
    {
        parent::__construct($model);
    }
}
