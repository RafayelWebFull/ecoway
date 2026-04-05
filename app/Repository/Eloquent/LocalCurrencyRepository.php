<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\LocalCurrency;
use App\Repository\LocalCurrencyRepositoryInterface;

final class LocalCurrencyRepository
    extends BaseRepository
    implements LocalCurrencyRepositoryInterface
{
    public function __construct(
        LocalCurrency $model
    )
    {
        parent::__construct($model);
    }
}
