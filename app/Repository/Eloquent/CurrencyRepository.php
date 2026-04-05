<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\Currency;
use App\Repository\CurrencyRepositoryInterface;

final class CurrencyRepository
    extends BaseRepository
    implements CurrencyRepositoryInterface
{
    public function __construct(
        Currency $model
    )
    {
        parent::__construct($model);
    }
}
