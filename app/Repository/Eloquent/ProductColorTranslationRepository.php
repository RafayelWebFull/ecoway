<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\ProductColorTranslation;
use App\Repository\ProductColorTranslationRepositoryInterface;

final class ProductColorTranslationRepository extends BaseRepository implements ProductColorTranslationRepositoryInterface
{
    public function __construct(
        ProductColorTranslation $model
    ) {
        parent::__construct($model);
    }

}
