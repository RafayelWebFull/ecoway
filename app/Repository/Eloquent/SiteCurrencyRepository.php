<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\SiteCurrency;
use App\Repository\SiteCurrencyRepositoryInterface;

final class SiteCurrencyRepository extends BaseRepository implements SiteCurrencyRepositoryInterface
{
    public function __construct(
        SiteCurrency $model
    ) {
        parent::__construct($model);
    }
}
