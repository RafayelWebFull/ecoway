<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\ProductTranslation;
use App\Repository\ProductTranslationRepositoryInterface;

final class ProductTranslationRepository extends BaseRepository implements ProductTranslationRepositoryInterface
{
    public function __construct(
        ProductTranslation $model
    ) {
        parent::__construct($model);
    }

}
